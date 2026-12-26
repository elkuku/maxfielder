<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\MaxfieldRepository;
use App\Service\PreviewImageBuilder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:maxfield:previews',
    description: 'Create the light and dark preview images of the maxfields'
)]
class MaxfieldPreviewsCommand
{
    public function __construct(
        private readonly MaxfieldRepository $maxfieldRepository,
        private readonly PreviewImageBuilder $previewImageBuilder,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Create the previews again, also where they exist')]
        bool $force = false,
    ): int {
        $created = 0;
        $kept = 0;
        $failed = [];

        foreach ($this->maxfieldRepository->findAll() as $maxfield) {
            $path = (string) $maxfield->getPath();

            if (!$force && $this->previewImageBuilder->hasPreviews($path)) {
                ++$kept;

                continue;
            }

            if ($this->previewImageBuilder->build($path)) {
                ++$created;
            } else {
                $failed[] = sprintf('%s (%s)', $maxfield->getName(), $path);
            }
        }

        if ([] !== $failed) {
            $io->warning(['No portals or links to draw for:', ...$failed]);
        }

        $io->success(sprintf('Created %d previews, kept %d existing ones.', $created, $kept));

        return Command::SUCCESS;
    }
}
