<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Waypoint;
use App\Parser\AbstractParser;
use App\Repository\WaypointRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

/**
 * Imports one batch of pasted portals and reports what happened to each of them.
 *
 * A portal is matched to an existing one by its location, like before.
 *
 * @phpstan-type ImportResult array{
 *     index: int,
 *     name: string,
 *     guid: string,
 *     status: string,
 *     message: string,
 *     image: string,
 *     imageMessage: string,
 * }
 */
class WaypointImporter
{
    /** New portal stored. */
    public const string CREATED = 'created';

    /** Existing portal overwritten ("Update existing portals"). */
    public const string UPDATED = 'updated';

    /** An existing portal without GUID got the GUID of the import. */
    public const string GUID_ADDED = 'guid_added';

    /** The portal is already there. */
    public const string UNCHANGED = 'unchanged';

    /** Another portal (different GUID) is stored at the same location. */
    public const string CONFLICT = 'conflict';

    /** GUID, title or location missing. */
    public const string INVALID = 'invalid';

    public const string IMAGE_SKIPPED = 'skipped';

    public const string IMAGE_NONE = 'none';

    public const string IMAGE_EXISTS = 'exists';

    public const string IMAGE_DOWNLOADED = 'downloaded';

    public const string IMAGE_FAILED = 'failed';

    public function __construct(
        private readonly WaypointRepository $waypointRepository,
        private readonly WayPointHelper $wayPointHelper,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<mixed> $items
     *
     * @return list<ImportResult>
     */
    public function import(
        AbstractParser $parser,
        array $items,
        int $offset,
        bool $importImages,
        bool $forceUpdate,
    ): array {
        $results = [];
        // Portals of this batch that are not flushed yet, by location.
        $pending = [];

        foreach (array_values($items) as $position => $item) {
            $results[] = $this->importItem($parser, $item, $offset + $position, $importImages, $forceUpdate, $pending);
        }

        $this->entityManager->flush();

        return $results;
    }

    /**
     * @param array<string, Waypoint> $pending
     *
     * @return ImportResult
     */
    private function importItem(
        AbstractParser $parser,
        mixed $item,
        int $index,
        bool $importImages,
        bool $forceUpdate,
        array &$pending,
    ): array {
        $wayPoint = is_array($item) ? $parser->createWayPoint($item) : null;

        if (!$wayPoint instanceof Waypoint) {
            return $this->result(
                $index,
                $this->readString($item, 'title'),
                $this->readString($item, 'guid'),
                self::INVALID,
                $this->translator->trans('GUID, title or location missing'),
            );
        }

        $key = $wayPoint->getLat().','.$wayPoint->getLon();
        $existing = $pending[$key] ?? $this->waypointRepository->findOneBy([
            'lat' => $wayPoint->getLat(),
            'lon' => $wayPoint->getLon(),
        ]);

        [$status, $message] = $existing instanceof Waypoint
            ? $this->merge($existing, $wayPoint, $forceUpdate)
            : $this->create($wayPoint);

        $pending[$key] = $existing ?? $wayPoint;

        $result = $this->result(
            $index,
            $this->wayPointHelper->cleanName((string) $wayPoint->getName()),
            (string) $wayPoint->getGuid(),
            $status,
            $message,
        );

        if ($importImages && self::CONFLICT !== $status) {
            [$result['image'], $result['imageMessage']] = $this->importImage($wayPoint);
        }

        return $result;
    }

    private function readString(mixed $item, string $key): string
    {
        return is_array($item) && is_string($item[$key] ?? null) ? $item[$key] : '';
    }

    /**
     * @return array{string, string}
     */
    private function create(Waypoint $wayPoint): array
    {
        $wayPoint->setName($this->wayPointHelper->cleanName((string) $wayPoint->getName()));
        $this->entityManager->persist($wayPoint);

        return [self::CREATED, $this->translator->trans('New portal')];
    }

    /**
     * @return array{string, string}
     */
    private function merge(Waypoint $existing, Waypoint $wayPoint, bool $forceUpdate): array
    {
        if ($existing->getGuid() === $wayPoint->getGuid()) {
            if (!$forceUpdate) {
                return [self::UNCHANGED, $this->translator->trans('Already stored')];
            }

            $oldName = (string) $existing->getName();
            $existing
                ->setName($this->wayPointHelper->cleanName((string) $wayPoint->getName()))
                ->setLat($wayPoint->getLat() ?? 0.0)
                ->setLon($wayPoint->getLon() ?? 0.0)
                ->setImage($wayPoint->getImage());

            return [
                self::UPDATED,
                $oldName === $existing->getName()
                    ? $this->translator->trans('Updated')
                    : $this->translator->trans('Updated, was "{name}"', ['name' => $oldName]),
            ];
        }

        if (null === $existing->getGuid() || '' === $existing->getGuid()) {
            $existing->setGuid((string) $wayPoint->getGuid());

            return [self::GUID_ADDED, $this->translator->trans('GUID added to "{name}"', ['name' => (string) $existing->getName()])];
        }

        return [
            self::CONFLICT,
            $this->translator->trans('Skipped: "{name}" (another GUID) is at this location', ['name' => (string) $existing->getName()]),
        ];
    }

    /**
     * @return array{string, string}
     */
    private function importImage(Waypoint $wayPoint): array
    {
        $guid = (string) $wayPoint->getGuid();
        $url = (string) $wayPoint->getImage();

        if ('' === $url) {
            return [self::IMAGE_NONE, $this->translator->trans('No image in the export')];
        }

        if (false !== $this->wayPointHelper->findImage($guid)) {
            return [self::IMAGE_EXISTS, $this->translator->trans('Image already there')];
        }

        try {
            $this->wayPointHelper->checkImage($guid, $url);
        } catch (Throwable $throwable) {
            return [self::IMAGE_FAILED, $throwable->getMessage()];
        }

        $path = $this->wayPointHelper->findImage($guid);

        if (!is_string($path) || 0 === (int) filesize($path)) {
            if (is_string($path)) {
                unlink($path);
            }

            return [self::IMAGE_FAILED, $this->translator->trans('Download failed')];
        }

        return [self::IMAGE_DOWNLOADED, $this->translator->trans('Image downloaded ({size} KB)', ['size' => (int) ceil((int) filesize($path) / 1024)])];
    }

    /**
     * @return ImportResult
     */
    private function result(int $index, string $name, string $guid, string $status, string $message): array
    {
        return [
            'index' => $index,
            'name' => $name,
            'guid' => $guid,
            'status' => $status,
            'message' => $message,
            'image' => self::IMAGE_SKIPPED,
            'imageMessage' => '',
        ];
    }
}
