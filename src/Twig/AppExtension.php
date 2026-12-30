<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\Maxfield;
use App\Entity\Waypoint;
use App\Service\MaxFieldHelper;
use App\Service\PreviewImageBuilder;
use App\Service\WayPointHelper;
use Twig\Attribute\AsTwigFunction;

class AppExtension
{
    public function __construct(
        private readonly WayPointHelper $wayPointHelper,
        private readonly MaxFieldHelper $maxFieldHelper,
        private readonly PreviewImageBuilder $previewImageBuilder,
    ) {
    }

    /**
     * @return array{light: string, dark: string}|null the light and dark preview images, if they exist
     */
    #[AsTwigFunction(name: 'previewImages')]
    public function previewImages(Maxfield $maxfield): ?array
    {
        return $this->previewImageBuilder->getWebPaths($maxfield->getPath() ?? '');
    }

    #[AsTwigFunction(name: 'hasImage')]
    public function hasImage(Waypoint $waypoint): bool
    {
        return (bool) $this->wayPointHelper->findImage($waypoint->getGuid());
    }

    #[AsTwigFunction(name: 'previewImage')]
    public function previewImage(Maxfield $maxfield): string
    {
        $image = $this->maxFieldHelper->getPreviewImage($maxfield->getPath() ?? '');

        return '' === $image ? 'images/no-preview.jpg' : $image;
    }

    #[AsTwigFunction(name: 'waypointCount')]
    public function waypointCount(Maxfield $maxfield): int
    {
        return $this->maxFieldHelper->getWaypointCount($maxfield->getPath() ?? '');
    }
}
