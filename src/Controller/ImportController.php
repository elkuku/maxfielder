<?php

declare(strict_types=1);

namespace App\Controller;

use App\Parser\WayPointParser;
use App\Service\WaypointImporter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use UnexpectedValueException;

/**
 * The page reads the pasted list in the browser and sends it here in small batches,
 * so it can show the result of every portal while the import runs.
 */
#[IsGranted('ROLE_ADMIN')]
class ImportController extends AbstractController
{
    private const string CSRF_ID = 'import';

    public function __construct(
        private readonly WayPointParser $wayPointParser,
        private readonly WaypointImporter $waypointImporter,
    ) {
    }

    #[Route(path: '/import', name: 'import', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('import/index.html.twig', [
            'csrfId' => self::CSRF_ID,
        ]);
    }

    /**
     * Tells the format of the pasted list from its first portals.
     */
    #[Route(path: '/import/analyze', name: 'import_analyze', methods: ['POST'])]
    public function analyze(Request $request): JsonResponse
    {
        try {
            $items = $this->getItems($request);

            return $this->json(['format' => $this->wayPointParser->detect($items)->getLabel()]);
        } catch (UnexpectedValueException $unexpectedValueException) {
            return $this->json(['error' => $unexpectedValueException->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    #[Route(path: '/import/batch', name: 'import_batch', methods: ['POST'])]
    public function batch(Request $request): JsonResponse
    {
        try {
            $items = $this->getItems($request);
            $parser = $this->wayPointParser->detect($items);
        } catch (UnexpectedValueException $unexpectedValueException) {
            return $this->json(['error' => $unexpectedValueException->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $payload = $request->toArray();

        return $this->json([
            'format' => $parser->getLabel(),
            'results' => $this->waypointImporter->import(
                $parser,
                $items,
                is_int($payload['offset'] ?? null) ? $payload['offset'] : 0,
                true === ($payload['importImages'] ?? false),
                true === ($payload['forceUpdate'] ?? false),
            ),
        ]);
    }

    /**
     * @return list<mixed>
     */
    private function getItems(Request $request): array
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->headers->get('X-CSRF-Token'))) {
            throw new UnexpectedValueException('The page has expired. Reload it and try again.');
        }

        $items = $request->toArray()['items'] ?? null;

        if (!is_array($items) || !array_is_list($items) || [] === $items) {
            throw new UnexpectedValueException('No portals sent.');
        }

        return $items;
    }
}
