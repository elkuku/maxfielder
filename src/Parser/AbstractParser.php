<?php

declare(strict_types=1);

namespace App\Parser;

use App\Entity\Waypoint;

/**
 * Reads the portals of one export format. The import works on single portals, so the
 * format can be detected from one item and a long list can be imported in batches.
 */
abstract class AbstractParser
{
    /**
     * Short label shown to the user, e.g. "KExport".
     */
    abstract public function getLabel(): string;

    /**
     * Whether one portal of the pasted list has this format's shape.
     *
     * @param array<mixed> $item
     */
    abstract public function supports(array $item): bool;

    /**
     * @param array<mixed> $item
     *
     * @return Waypoint|null null when the portal has no GUID, title or location
     */
    abstract public function createWayPoint(array $item): ?Waypoint;

    /**
     * @param array<mixed> $item
     */
    protected function getString(array $item, string $key): string
    {
        $value = $item[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    protected function toFloat(mixed $value): ?float
    {
        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))
            ? (float) $value
            : null;
    }

    /**
     * @param array<mixed> $item
     */
    protected function buildWayPoint(array $item, mixed $lat, mixed $lon): ?Waypoint
    {
        $guid = $this->getString($item, 'guid');
        $title = $this->getString($item, 'title');
        $lat = $this->toFloat($lat);
        $lon = $this->toFloat($lon);

        if ('' === $guid || '' === $title || null === $lat || null === $lon) {
            return null;
        }

        return new Waypoint()
            ->setGuid($guid)
            ->setName($title)
            ->setLat($lat)
            ->setLon($lon)
            ->setImage($this->getString($item, 'image'));
    }
}
