<?php

declare(strict_types=1);

namespace App\Parser\Type;

use App\Entity\Waypoint;
use App\Parser\AbstractParser;

/**
 * IITC KExport: {"guid", "title", "lat", "lng", "image"}.
 */
class KExport extends AbstractParser
{
    public function getLabel(): string
    {
        return 'KExport';
    }

    public function supports(array $item): bool
    {
        return array_key_exists('lat', $item) && array_key_exists('lng', $item);
    }

    public function createWayPoint(array $item): ?Waypoint
    {
        return $this->buildWayPoint($item, $item['lat'] ?? null, $item['lng'] ?? null);
    }
}
