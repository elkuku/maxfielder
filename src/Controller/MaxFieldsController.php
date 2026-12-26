<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Maxfield;
use App\Enum\MapBoxProfilesEnum;
use App\Enum\MapBoxStylesEnum;
use App\Enum\MapProvidersEnum;
use App\Enum\MaxfieldEngineEnum;
use App\Exception\KeyImportException;
use App\Form\MaxfieldFormType;
use App\Repository\WaypointRepository;
use App\Service\IngressHelper;
use App\Service\MaxFieldGenerator;
use App\Service\MaxFieldHelper;
use App\Service\MobileExportBuilder;
use App\Service\PreviewImageBuilder;
use App\Service\UserSettingsProvider;
use App\Type\MaxfieldCreateType;
use App\Type\MaxfieldOptions;
use App\Type\MaxfieldStatus;
use App\Type\UserDataType;
use Doctrine\ORM\EntityManagerInterface;
use Elkuku\MaxfieldParser\JsonHelper;
use Exception;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Profiler\Profiler;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Throwable;

#[IsGranted('ROLE_AGENT')]
class MaxFieldsController extends BaseController
{
    public function __construct(
        private readonly MaxFieldHelper $maxFieldHelper,
        private readonly IngressHelper $ingressHelper,
        private readonly WaypointRepository $repository,
        private readonly MaxFieldGenerator $maxFieldGenerator,
        private readonly EntityManagerInterface $entityManager,
        private readonly PreviewImageBuilder $previewImageBuilder,
        private readonly UserSettingsProvider $userSettingsProvider,
    ) {
    }

    #[Route(path: 'maxfield/show/{path:maxfield}', name: 'max_fields_result', methods: ['GET'])]
    public function display(Maxfield $maxfield): Response
    {
        $path = $maxfield->getPath() ?? '';
        $info = $this->maxFieldHelper->getMaxField($path);
        $waypointIdMap = $this->maxFieldHelper->getWaypointsIdMap($path);

        $savedOptions = $this->maxFieldGenerator->readOptions($path);

        return $this->render(
            'maxfield/result.html.twig',
            [
                'maxfield' => $maxfield,
                'info' => $info,
                'savedOptions' => $savedOptions,
                'runOptions' => $savedOptions ?? $this->getDefaultRunOptions(count($info->agentsInfo)),
                'engines' => MaxfieldEngineEnum::cases(),
                'steps' => $this->maxFieldHelper->getFrameSteps($path, $info),
                'waypointIdMap' => $waypointIdMap,
                'frameExt' => $this->maxFieldHelper->getFrameExtension($path),
            ]
        );
    }

    #[Route(path: 'maxfield/clear-user-data/{path:maxfield}', name: 'maxfield_clear_user_data', methods: ['POST'])]
    public function clearUserData(
        Maxfield $maxfield,
        Request $request,
    ): JsonResponse {
        if (!$this->isSubmitTokenValid($request)) {
            return $this->json(['error' => $this->trans('The page has expired. Reload it and try again.')], Response::HTTP_FORBIDDEN);
        }

        $response = [];
        try {
            /** @var array{agentNum: int|string} $data */
            $data = json_decode($request->getContent(), true);

            $agentNum = (int) $data['agentNum'];

            $maxfield->setCurrentPointWithUser('-1', $agentNum);
            $maxfield->setFarmDoneWithUser([], $agentNum);
            $maxfield->setUserKeysWithUser([], $agentNum);
            $this->entityManager->flush();
            $response['result'] = 'cleared';
            $code = 200;
        } catch (Exception $exception) {
            $response['error'] = $this->trans($exception->getMessage());
            $code = 500;
        }

        return $this->json($response, $code);
    }

    #[Route(path: 'maxfield/submit-user-data/{path:maxfield}', name: 'maxfield_submit_user_data', methods: ['POST'])]
    public function submitUserData(
        Maxfield $maxfield,
        Request $request,
    ): JsonResponse {
        if (!$this->isSubmitTokenValid($request)) {
            return $this->json(['error' => $this->trans('The page has expired. Reload it and try again.')], Response::HTTP_FORBIDDEN);
        }

        $response = [];
        $status = 200;

        /** @var array{agentNum: int|string, keys?: string, current_point?: string, farm_done?: array<int>} $data */
        $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $agentNum = (int) $data['agentNum'];

        $keys = $data['keys'] ?? null;
        $currentPoint = $data['current_point'] ?? null;
        $farmDone = $data['farm_done'] ?? null;

        if (null !== $currentPoint) {
            $maxfield->setCurrentPointWithUser((string) $currentPoint, $agentNum);
            $this->entityManager->flush();
        }

        if (null !== $farmDone) {
            $maxfield->setFarmDoneWithUser($farmDone, $agentNum);
            $this->entityManager->flush();
        }

        if (null !== $keys) {
            [$response, $status] = $this->importKeys($maxfield, $agentNum, $keys);
        }

        return $this->json($response, $status);
    }

    /**
     * @return array{array<string, string>, int} the response data and the HTTP status
     */
    private function importKeys(Maxfield $maxfield, int $agentNum, string $keys): array
    {
        try {
            $parsedKeys = $this->ingressHelper->parseKeysString($keys);
        } catch (KeyImportException $keyImportException) {
            return [['error' => $this->trans($keyImportException->getMessage(), $keyImportException->parameters)], 422];
        }

        if ([] === $parsedKeys) {
            return [['error' => $this->trans('The key list has a header line but no keys.')], 422];
        }

        $waypointIdMap = $this->maxFieldHelper->getWaypointsIdMap($maxfield->getPath() ?? '');
        $existingKeys = $this->ingressHelper->getExistingKeysForMaxfield($waypointIdMap, $parsedKeys);

        if ([] === $existingKeys) {
            return [['error' => $this->trans(
                "The export has keys for {count} portals, but none of them is in this plan. Export the portals of this plan's area.",
                ['count' => count($parsedKeys)]
            )], 422];
        }

        $maxfield->setUserKeysWithUser($existingKeys, $agentNum);
        $this->entityManager->flush();

        return [['result' => $this->trans(
            'Added key info for {count} of the {total} portals of this plan.',
            ['count' => count($existingKeys), 'total' => count($waypointIdMap)]
        )], 200];
    }

    #[Route('maxfield/play/{path:maxfield}', name: 'maxfield_play', methods: ['GET'])]
    public function play(Maxfield $maxfield): Response
    {
        $userSettings = $this->userSettingsProvider->forUser($this->getUser());

        if (MapProvidersEnum::leaflet === $userSettings->mapProvider) {
            $path = $maxfield->getPath() ?? '';

            return $this->render(
                'leaflet/maxfield/play.html.twig',
                [
                    'maxfield' => $maxfield,
                    'jsonData' => new JsonHelper()->getJson($this->maxFieldHelper->getParser($path)),
                    'waypointIdMap' => $this->maxFieldHelper->getWaypointsIdMap($path),
                ]
            );
        }

        return $this->render(
            'maxfield/play.html.twig',
            [
                'maxfield' => $maxfield,
                'mapboxStylesOptions' => MapBoxStylesEnum::forSelect(),
                'mapboxProfilesOptions' => MapBoxProfilesEnum::forSelect(),
                'defaultStyle' => $userSettings->defaultStyle,
                'defaultProfile' => $userSettings->defaultProfile,
            ]
        );
    }

    #[Route('maxfield/get-data/{path:maxfield}', name: 'maxfield_get_data', methods: ['GET'])]
    public function getData(Maxfield $maxfield): JsonResponse
    {
        $path = $maxfield->getPath() ?? '';
        $json = new JsonHelper()
            ->getJsonData($this->maxFieldHelper->getParser($path));

        return $this->json([
            'jsonData' => $json,
            'waypointIdMap' => $this->maxFieldHelper->getWaypointsIdMap($path),
        ]);
    }

    #[Route('maxfield/get-user-data/{path:maxfield}', name: 'maxfield_get_user_data', methods: ['POST'])]
    public function getUserData(
        Maxfield $maxfield,
        #[MapRequestPayload]
        UserDataType $data,
    ): JsonResponse {
        $userData = $maxfield->getUserData();

        if ($userData && array_key_exists($data->userId, $userData)) {
            return $this->json($userData[$data->userId]);
        }

        return $this->json([]);
    }

    #[Route(path: 'maxfield/export', name: 'export-maxfields', methods: ['POST'])]
    public function generateMaxFields(
        Request $request,
        //   #[MapRequestPayload] MaxfieldCreateType $maxfieldType,
    ): Response {
        if (!$this->isSubmitTokenValid($request)) {
            $this->addTranslatedFlash('danger', 'The page has expired. Reload it and try again.');

            return $this->redirectToRoute('app_maxfields_plan');
        }

        $maxfieldType = new MaxfieldCreateType();
        $maxfieldType->points = (string) $request->request->get('points');
        $maxfieldType->buildName = (string) $request->request->get('buildName');
        $maxfieldType->skipPlots = (bool) $request->request->get('skipPlots');
        $maxfieldType->skipStepPlots = (bool) $request->request->get('skipStepPlots');
        $maxfieldType->skipMapBackground = (bool) $request->request->get('skipMapBackground');
        $maxfieldType->walkLess = (bool) $request->request->get('walkLess');
        $maxfieldType->playersNum = (int) $request->request->get('playersNum');

        $wayPoints = $this->repository->findBy(['id' => $maxfieldType->getPoints()]);
        $maxField = $this->maxFieldGenerator->convertWayPointsToMaxFields($wayPoints);
        $waypointMap = $this->maxFieldGenerator->getWaypointsMap($wayPoints);

        $userSettings = $this->userSettingsProvider->forUser($this->getUser());
        $pythonOptions = MaxfieldOptions::engineHasPythonOptions($userSettings->maxfieldEngine);

        $options = new MaxfieldOptions(
            playersNum: $maxfieldType->getPlayersNum(),
            engine: $userSettings->maxfieldEngine,
            skipPlots: $maxfieldType->skipPlots,
            skipStepPlots: $maxfieldType->skipStepPlots,
            skipMapBackground: $pythonOptions && $maxfieldType->skipMapBackground,
            walkLess: $pythonOptions && $maxfieldType->walkLess,
            dockerContainer: $userSettings->dockerContainer,
        );

        $projectName = $maxfieldType->getProjectName();

        $this->maxFieldGenerator->generate(
            $projectName,
            $maxField,
            $waypointMap,
            $options,
        );

        $maxfield = new Maxfield()
            ->setName($maxfieldType->buildName)
            ->setPath($projectName)
            ->setOwner($this->getUser());

        $this->entityManager->persist($maxfield);
        $this->entityManager->flush();

        return $this->render(
            'maxfield/status.html.twig',
            [
                'maxfield' => $maxfield,
            ]
        );
    }

    /**
     * The header and form of the re-run modal, for the home page.
     */
    #[Route(path: 'maxfield/rerun-form/{id}', name: 'maxfield_rerun_form', methods: ['GET'])]
    public function rerunForm(Maxfield $maxfield): Response
    {
        $path = $maxfield->getPath() ?? '';
        $savedOptions = $this->maxFieldGenerator->readOptions($path);
        $runOptions = $savedOptions;

        if (!$runOptions instanceof MaxfieldOptions) {
            // Older plans have no saved options: take the agent count from the output, as the result page does.
            try {
                $agentCount = count($this->maxFieldHelper->getMaxField($path)->agentsInfo);
            } catch (Throwable) {
                $agentCount = 1;
            }

            $runOptions = $this->getDefaultRunOptions($agentCount);
        }

        return $this->render(
            'maxfield/_rerun_modal_content.html.twig',
            [
                'maxfield' => $maxfield,
                'savedOptions' => $savedOptions,
                'runOptions' => $runOptions,
                'engines' => MaxfieldEngineEnum::cases(),
            ]
        );
    }

    #[Route(path: 'maxfield/generate-variant/{id}', name: 'maxfield_generate_variant', methods: ['POST'])]
    public function generateVariant(
        Maxfield $maxfield,
        Request $request,
    ): Response {
        $error = $this->getVariantRequestError($request);

        if (null !== $error) {
            $this->addTranslatedFlash('danger', $error);

            return $this->redirectToRoute('max_fields_result', ['path' => $maxfield->getPath()]);
        }

        $playersNum = $request->request->getInt('playersNum', 1);
        $fieldIterations = $request->request->getInt('fieldIterations', MaxfieldOptions::DEFAULT_FIELD_ITERATIONS);

        $originalPath = $maxfield->getPath() ?? '';
        $userSettings = $this->userSettingsProvider->forUser($this->getUser());

        $engine = MaxfieldEngineEnum::tryFrom((string) $request->request->get('engine'))
            ?? $userSettings->maxfieldEngine;
        $pythonOptions = MaxfieldOptions::engineHasPythonOptions($engine);

        $options = new MaxfieldOptions(
            playersNum: $playersNum,
            engine: $engine,
            skipPlots: $request->request->getBoolean('skipPlots'),
            skipStepPlots: $request->request->getBoolean('skipStepPlots'),
            skipMapBackground: $pythonOptions && $request->request->getBoolean('skipMapBackground'),
            walkLess: $pythonOptions && $request->request->getBoolean('walkLess'),
            fieldIterations: $fieldIterations,
            dockerContainer: '' !== $userSettings->dockerContainer
                ? $userSettings->dockerContainer
                : ($this->maxFieldGenerator->readOptions($originalPath)->dockerContainer ?? ''),
        );

        try {
            $newProjectName = $this->maxFieldGenerator->generateVariant($originalPath, $options);

            // "Name -vN" with the N of the new folder, also when re-running a re-run
            preg_match('/-v\d+$/', $newProjectName, $matches);
            $vSuffix = $matches[0] ?? '-v1';
            $baseName = preg_replace('/ -v\d+$/', '', (string) $maxfield->getName()) ?? '';

            $newMaxfield = new Maxfield()
                ->setName($baseName.' '.$vSuffix)
                ->setPath($newProjectName)
                ->setOwner($this->getUser());

            $this->entityManager->persist($newMaxfield);
            $this->entityManager->flush();

            // Render the status page directly (form has target="_blank")
            return $this->render(
                'maxfield/status.html.twig',
                [
                    'maxfield' => $newMaxfield,
                ]
            );
        } catch (Exception $exception) {
            $this->addTranslatedFlash('danger', 'Could not run the maxfield again: {error}', ['error' => $exception->getMessage()]);

            return $this->redirectToRoute('max_fields_result', ['path' => $originalPath]);
        }
    }

    private function getVariantRequestError(Request $request): ?string
    {
        $playersNum = $request->request->getInt('playersNum', 1);
        $fieldIterations = $request->request->getInt('fieldIterations', MaxfieldOptions::DEFAULT_FIELD_ITERATIONS);

        return match (true) {
            !$this->isSubmitTokenValid($request) => 'The page has expired. Reload it and try again.',
            $playersNum < 1 || $playersNum > MaxfieldOptions::MAX_AGENTS => 'Invalid number of agents',
            $fieldIterations < 1 || $fieldIterations > MaxfieldOptions::MAX_FIELD_ITERATIONS => 'Invalid number of field plans',
            default => null,
        };
    }

    #[Route(path: 'maxfield/edit/{id}', name: 'maxfield_edit', methods: [
        'GET',
        'POST',
    ])]
    public function edit(
        Maxfield $maxfield,
        Request $request,
    ): RedirectResponse|Response {
        $this->denyAccessUnlessGranted(
            'modify',
            $maxfield,
            'You are not allowed to edit this item :('
        );

        $form = $this->createForm(MaxfieldFormType::class, $maxfield);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $maxfield = $form->getData();
            $this->entityManager->persist($maxfield);
            $this->entityManager->flush();
            $this->addTranslatedFlash('success', 'Maxfield updated!');

            return $this->redirectToRoute('default');
        }

        $template = $request->query->get('partial') ? '_form' : 'edit';

        return $this->render(
            sprintf('maxfield/%s.html.twig', $template),
            [
                'form' => $form,
            ]
        );
    }

    #[Route(path: 'maxfield/delete/{id}', name: 'max_fields_delete', methods: ['POST'])]
    public function delete(
        Maxfield $maxfield,
        Request $request,
    ): RedirectResponse {
        $this->denyAccessUnlessGranted(
            'modify',
            $maxfield,
            'You are not allowed to delete this item :('
        );

        if (!$this->isSubmitTokenValid($request)) {
            $this->addTranslatedFlash('danger', 'The page has expired. Reload it and try again.');

            return $this->redirectToRoute('default');
        }

        $item = $maxfield->getPath();
        try {
            $this->maxFieldGenerator->remove((string) $item);

            $this->entityManager->remove($maxfield);
            $this->entityManager->flush();

            $this->addTranslatedFlash('success', '{name} has been removed.', ['name' => (string) $item]);
        } catch (IOException $ioException) {
            $this->addFlash('warning', $ioException->getMessage());
        }

        return $this->redirectToRoute('default');
    }

    #[Route(path: 'maxfield/delete-files/{item}', name: 'maxfield_delete_files', methods: ['POST'])]
    public function deleteFiles(string $item, Request $request): RedirectResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You are not allowed to delete this item :(');
        }

        if (!$this->isSubmitTokenValid($request)) {
            $this->addTranslatedFlash('danger', 'The page has expired. Reload it and try again.');

            return $this->redirectToRoute('default');
        }

        try {
            $this->maxFieldGenerator->remove($item);

            $this->addTranslatedFlash('success', '{name} has been removed.', ['name' => $item]);
        } catch (IOException $ioException) {
            $this->addFlash('warning', $ioException->getMessage());
        }

        return $this->redirectToRoute('default');
    }

    #[Route(path: 'maxfield/status/{id}', name: 'maxfield_status', methods: ['GET'])]
    public function status(Maxfield $maxfield): JsonResponse
    {
        $maxfieldStatus = new MaxfieldStatus($this->maxFieldHelper)
            ->fromMaxfield($maxfield);

        $status = $maxfieldStatus->getStatus();

        if ('finished' === $status) {
            $this->previewImageBuilder->buildIfMissing($maxfield->getPath() ?? '');
        }

        if ('finished' === $status && null === $maxfield->getPlanResults()) {
            $logContent = $this->maxFieldHelper->getLog($maxfield->getPath() ?? '');
            $planResults = $this->maxFieldHelper->parsePlanResults($logContent);
            if (null !== $planResults) {
                $maxfield->setPlanResults($planResults);
                $this->entityManager->flush();
            }
        }

        return $this->json($maxfieldStatus);
    }

    #[Route(path: 'maxfield/{id}/plan-results/parse', name: 'maxfield_parse_plan_results', methods: ['POST'])]
    public function parsePlanResults(Maxfield $maxfield): RedirectResponse
    {
        $path = $maxfield->getPath() ?? '';

        try {
            $logContent = $this->maxFieldHelper->getLog($path);
            $planResults = $this->maxFieldHelper->parsePlanResults($logContent);

            if ($planResults !== null) {
                $maxfield->setPlanResults($planResults);
                $this->entityManager->flush();

                $this->addFlash('success', 'Plan results loaded from log file.');

                return $this->redirectToRoute('max_fields_result', ['path' => $path]);
            }
        } catch (\Exception) {
            // No log file or unreadable — fall through to manual form
        }

        return $this->redirectToRoute('max_fields_result', [
            'path' => $path,
            'manual' => 1,
        ]);
    }

    #[Route(path: 'maxfield/{id}/plan-results/save', name: 'maxfield_save_plan_results', methods: ['POST'])]
    public function savePlanResults(Maxfield $maxfield, Request $request): RedirectResponse
    {
        $path = $maxfield->getPath() ?? '';
        $portals = $this->maxFieldHelper->getPortalCount($path);

        $planResults = $this->maxFieldHelper->calculatePlanResults(
            portals: $portals,
            links: (int) $request->request->get('links', '0'),
            fields: (int) $request->request->get('fields', '0'),
            maxKeysNeeded: (int) $request->request->get('max_keys_needed', '0'),
        );

        $maxfield->setPlanResults($planResults);
        $this->entityManager->flush();

        $this->addFlash('success', 'Plan results saved successfully.');

        return $this->redirectToRoute('max_fields_result', ['path' => $path]);
    }

    #[Route(path: 'maxfield/view-status/{id}', name: 'maxfield_view_status', methods: ['GET'])]
    public function viewStatus(Maxfield $maxfield): Response
    {
        return $this->render(
            'maxfield/status.html.twig',
            [
                'maxfield' => $maxfield,
            ]
        );
    }

    #[Route(path: 'maxfield/toggle-favourite/{id}', name: 'maxfield_toggle_favourite', methods: ['GET'])]
    public function toggleFavourite(
        Maxfield $maxfield
    ): JsonResponse {
        $newState = $this->getUser()?->toggleFavourite($maxfield);

        $this->entityManager->flush();

        return $this->json([
            'new-state' => $newState,
        ]);
    }

    #[Route(path: 'maxfield/plan', name: 'app_maxfields_plan', methods: ['GET'])]
    public function plan(
        #[Autowire('%env(APP_DEFAULT_LAT)%')]
        float $defaultLat,
        #[Autowire('%env(APP_DEFAULT_LON)%')]
        float $defaultLon,
        #[Autowire('%env(APP_DEFAULT_ZOOM)%')]
        float $defaultZoom,
    ): Response {
        $user = $this->getUser();
        $lat = $user?->getParam('lat') ?: $defaultLat;
        $lon = $user?->getParam('lon') ?: $defaultLon;
        $zoom = $user?->getParam('zoom') ?: $defaultZoom;

        if (MapProvidersEnum::leaflet === $this->userSettingsProvider->forUser($user)->mapProvider) {
            return $this->render('leaflet/maxfield/plan.html.twig', [
                'lat' => $lat,
                'lon' => $lon,
                'zoom' => $zoom,
            ]);
        }

        return $this->render('maxfield/plan.html.twig', [
            'lat' => $lat,
            'lon' => $lon,
            'zoom' => $zoom,
        ]);
    }

    #[Route(path: 'maxfield/export-mobile/{path:maxfield}', name: 'maxfield_export_mobile', methods: ['GET'])]
    public function exportMobile(
        Maxfield $maxfield,
        Request $request,
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
        ?Profiler $profiler,
        MobileExportBuilder $exportBuilder,
    ): Response {
        $profiler?->disable();

        $path = $maxfield->getPath() ?? '';
        $info = $this->maxFieldHelper->getMaxField($path);

        // Use the actual number of agents if the plan has more than requested
        $numAgents = max((int) $request->query->get('count', '1'), count($info->agentsInfo));

        $html = $this->renderView('maxfield/export.html.twig', [
            'maxfield' => $maxfield,
            'info' => $info,
            'steps' => $this->maxFieldHelper->getFrameSteps($path, $info),
            'waypointIdMap' => $this->maxFieldHelper->getWaypointsIdMap($path),
            'frames' => $exportBuilder->loadFrames($projectDir.'/public/maxfields/'.$path.'/frames'),
            'agentNames' => $exportBuilder->buildAgentNames(
                $request->query->all('agent'),
                $numAgents,
                $this->getUser()?->getUserParams()->agentName ?? '',
            ),
            'numAgents' => $numAgents,
        ]);

        // The toolbar is injected by WebDebugToolbarListener right before </body>, so cut it off there
        $html = $exportBuilder->stripDebugToolbar($html);

        return new Response($html, Response::HTTP_OK, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    #[Route(path: 'maxfield/{path:maxfield}/export-frames-json', name: 'maxfield_export_frames_json', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function exportFramesJson(
        Maxfield $maxfield,
        Request $request,
        #[Autowire('%kernel.project_dir%')] string $projectDir,
    ): Response
    {
        $path = $maxfield->getPath() ?? '';
        $info = $this->maxFieldHelper->getMaxField($path);
        $steps = $info->steps;

        // Build agent name map: start from agentsInfo defaults, then override with query params
        $agentNamesParam = $request->query->all('agent');
        $agentNames = [];
        foreach ($info->agentsInfo as $agentInfo) {
            $num = $agentInfo->agentNumber;
            $agentNames[$num] = $agentNamesParam[$num] ?? 'Agent '.$num;
        }

        $framesDir = $projectDir.'/public/maxfields/'.$path.'/frames';
        $data = [];

        if (is_dir($framesDir)) {
            $files = scandir($framesDir);
            $frameFiles = [];

            foreach ($files as $file) {
                if (preg_match('/^frame_(\d+)\.gif$/', $file, $matches)) {
                    $frameFiles[(int) $matches[1]] = $file;
                }
            }

            ksort($frameFiles);

            foreach ($frameFiles as $frameNum => $file) {
                if (0 === $frameNum) {
                    continue; // Skip initial frame (no action)
                }

                $stepIndex = $frameNum - 1;

                if (!isset($steps[$stepIndex])) {
                    continue;
                }

                $step = $steps[$stepIndex];
                $fullPath = $framesDir.'/'.$file;
                $imageData = file_get_contents($fullPath);
                $base64 = is_string($imageData) ? base64_encode($imageData) : '';

                $data[] = [
                    'frame' => $frameNum,
                    'accion' => 1 === $step->action ? 'link' : 'move',
                    'imagen' => 'data:image/gif;base64,'.$base64,
                    'agentNum' => $step->agentNum,
                    'agentName' => $agentNames[$step->agentNum] ?? ('Agent '.$step->agentNum),
                    'from' => $step->originName.' ('.$step->originNum.')',
                    'to' => $step->destinationName.' ('.$step->destinationNum.')',
                ];
            }
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return new Response($json, Response::HTTP_OK, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.(($maxfield->getName() ?? $path) ?: 'frames').'.json"',
        ]);
    }

    private function getDefaultRunOptions(int $agentCount): MaxfieldOptions
    {
        $userSettings = $this->userSettingsProvider->forUser($this->getUser());

        return new MaxfieldOptions(
            playersNum: max(1, $agentCount),
            engine: $userSettings->maxfieldEngine,
        );
    }
}
