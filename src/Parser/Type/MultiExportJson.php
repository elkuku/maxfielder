<?php

declare(strict_types=1);

namespace App\Parser\Type;

use App\Entity\Waypoint;
use App\Parser\AbstractParser;

/**
 * IITC Multi Export (JSON): {"guid", "title", "coordinates": {"lat", "lng"}, "image"}.
 */
class MultiExportJson extends AbstractParser
{
    public function getLabel(): string
    {
        return 'Multi Export (JSON)';
    }

    public function supports(array $item): bool
    {
        return isset($item['coordinates']) && is_array($item['coordinates']);
    }

    public function createWayPoint(array $item): ?Waypoint
    {
        $coordinates = is_array($item['coordinates'] ?? null) ? $item['coordinates'] : [];

        return $this->buildWayPoint($item, $coordinates['lat'] ?? null, $coordinates['lng'] ?? null);
    }
}
