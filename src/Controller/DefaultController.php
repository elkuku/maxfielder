<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Maxfield;
use App\Repository\MaxfieldRepository;
use App\Service\MaxFieldHelper;
use App\Service\PreviewImageBuilder;
use App\Type\MaxfieldStatus;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use UnexpectedValueException;

class DefaultController extends BaseController
{
    public function __construct(
        private readonly MaxfieldRepository $maxfieldRepository,
        private readonly MaxFieldHelper $maxFieldHelper,
        private readonly PreviewImageBuilder $previewImageBuilder,
    ) {
    }

    #[Route('/', name: 'default', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();

        if (null === $user) {
            return $this->redirectToRoute('login');
        }

        $favourites = $user->getFavourites();
        $searchTerm = $request->query->get('q');
        $maxfields = $this->maxfieldRepository->search($searchTerm);
        $template = $this->getTemplate($request->query->get('partial'));
        $isAgent = $this->isGranted('ROLE_AGENT');

        return $this->render(
            sprintf('default/%s.html.twig', $template),
            [
                'maxfields' => $maxfields,
                'favourites' => $favourites,
                'searchTerm' => $searchTerm,
                'statuses' => $isAgent && in_array($template, ['index', '_contentList'], true)
                    ? $this->getStatuses($maxfields)
                    : [],
                'unregisteredFolders' => 'index' === $template && $this->isGranted('ROLE_ADMIN')
                    ? $this->getUnregisteredFolders()
                    : [],
            ]
        );
    }

    private function getTemplate(?string $partial): string
    {
        if (null === $partial || '' === $partial) {
            return 'index';
        }

        if (!in_array($partial, ['searchPreview', 'favourites', 'contentList'], true)) {
            throw new UnexpectedValueException('Invalid partial');
        }

        return '_'.$partial;
    }

    /**
     * @param Maxfield[] $maxfields
     *
     * @return array<int, string> run status by maxfield ID
     */
    private function getStatuses(array $maxfields): array
    {
        $statuses = [];

        foreach ($maxfields as $maxfield) {
            $status = new MaxfieldStatus($this->maxFieldHelper)
                ->fromMaxfield($maxfield)
                ->getStatus();

            if ('finished' === $status) {
                // Plans that finished since the last look get their preview images now.
                $this->previewImageBuilder->buildIfMissing($maxfield->getPath() ?? '');
            }

            $statuses[(int) $maxfield->getId()] = $status;
        }

        return $statuses;
    }

    /**
     * Folders in the output directory that no maxfield in the database points to.
     *
     * @return string[]
     */
    private function getUnregisteredFolders(): array
    {
        $paths = array_map(
            static fn (Maxfield $maxfield): string => (string) $maxfield->getPath(),
            $this->maxfieldRepository->findAll()
        );

        $folders = array_values(array_diff($this->maxFieldHelper->getList(), $paths));
        sort($folders);

        return $folders;
    }
}
