<?php

declare(strict_types=1);

namespace App\Service;

use App\Type\WaypointMap;
use DirectoryIterator;
use Elkuku\MaxfieldParser\MaxfieldParser;
use Elkuku\MaxfieldParser\Type\MaxField;
use Elkuku\MaxfieldParser\Type\Step;
use FilesystemIterator;
use InvalidArgumentException;
use RuntimeException;
use SplFileInfo;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\FileNotFoundException;
use UnexpectedValueException;

readonly class MaxFieldHelper
{
    public const int AP_PER_PORTAL = 1750;
    public const int AP_PER_LINK = 313;
    public const int AP_PER_FIELD = 1250;

    private string $rootDir;

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        string $projectDir,
        #[Autowire(env: 'MAXFIELD_VERSION')]
        private int $maxfieldVersion
    ) {
        $this->rootDir = $projectDir.'/public/maxfields';
    }

    /**
     * @return array<string>
     */
    public function getList(): array
    {
        $list = [];

        foreach (new DirectoryIterator($this->rootDir) as $fileInfo) {
            if (!$fileInfo->isDir()) {
                continue;
            }

            if ($fileInfo->isDot()) {
                continue;
            }

            $list[] = $fileInfo->getFilename();
        }

        sort($list);

        return $list;
    }

    public function getParser(string $item = ''): MaxfieldParser
    {
        $dir = '' !== $item && '0' !== $item ? $this->rootDir.'/'.$item : $this->rootDir;

        return new MaxfieldParser($dir);
    }

    public function getMaxField(string $item): MaxField
    {
        return $this->getParser()->parse($item);
    }

    public function getLog(string $item): string
    {
        $path = $this->rootDir.'/'.$item.'/log.txt';

        if (false === file_exists($path)) {
            throw new FileNotFoundException();
        }

        $contents = file_get_contents($path);

        if (false === $contents) {
            throw new RuntimeException('Cannot read file: '.$path);
        }

        return str_replace($this->rootDir, '...', $contents);
    }

    /**
     * Whether the maxfield process of a run is still alive.
     *
     * Returns false when the process recorded in pid.txt is gone, or - for
     * runs without a pid.txt - when nothing in the run folder changed for
     * $staleAfter seconds. Returns null when it can't tell (assume running).
     */
    public function isRunAlive(string $item, int $staleAfter = 3600): ?bool
    {
        $dir = $this->rootDir.'/'.$item;

        if (is_file($dir.'/pid.txt') && is_dir('/proc')) {
            return $this->isMaxfieldPidAlive($dir.'/pid.txt');
        }

        $lastChange = $this->getLastChange($dir);

        if (null === $lastChange || time() - $lastChange <= $staleAfter) {
            return null;
        }

        return false;
    }

    private function isMaxfieldPidAlive(string $pidFile): ?bool
    {
        $pid = (int) trim((string) file_get_contents($pidFile));

        if ($pid <= 0) {
            return null;
        }

        $cmdlineFile = '/proc/'.$pid.'/cmdline';
        $cmdline = is_readable($cmdlineFile) ? file_get_contents($cmdlineFile) : false;

        // Check the command too, in case the PID was reused by another program
        return false !== $cmdline && str_contains($cmdline, 'maxfield');
    }

    /**
     * Newest modification time of the run folder, its files and its frames.
     */
    private function getLastChange(string $dir): ?int
    {
        if (!is_dir($dir)) {
            return null;
        }

        return max(
            (int) filemtime($dir),
            $this->newestFileTime($dir),
            $this->newestFileTime($dir.'/frames'),
        );
    }

    private function newestFileTime(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }

        $newest = 0;

        foreach (new FilesystemIterator($dir) as $file) {
            if ($file instanceof SplFileInfo) {
                $newest = max($newest, (int) $file->getMTime());
            }
        }

        return $newest;
    }

    /**
     * Seconds since the run was started (its command.txt was written).
     */
    public function getElapsedSeconds(string $item): ?int
    {
        $file = $this->rootDir.'/'.$item.'/command.txt';

        return is_file($file) ? max(0, time() - (int) filemtime($file)) : null;
    }

    /**
     * Frames already converted for the GIF (maxfield converts them in a
     * temporary gif_* folder before gifsicle merges them).
     */
    public function countGifFrames(string $item): int
    {
        return count(glob($this->rootDir.'/'.$item.'/gif_*/frame_*.gif') ?: []);
    }

    /**
     * Image type of the step-by-step frames: the PHP engine writes
     * frame_*.gif, Python maxfield frame_*.png.
     */
    public function getFrameExtension(string $item): string
    {
        return is_file($this->rootDir.sprintf('/%s/frames/frame_00000.png', $item)) ? 'png' : 'gif';
    }

    /**
     * The steps that match the frames 1..n: the PHP engine draws a frame
     * for every link and every move between portals, Python maxfield
     * (--frame_per_link) only one per link.
     *
     * @return list<Step>
     */
    public function getFrameSteps(string $item, MaxField $info): array
    {
        if ('png' !== $this->getFrameExtension($item)) {
            return array_values($info->steps);
        }

        return array_values(array_filter(
            $info->steps,
            static fn (Step $step): bool => Step::TYPE_LINK === $step->action,
        ));
    }

    public function filesFinished(string $item): bool
    {
        return file_exists($this->rootDir.sprintf('/%s/key_preparation.txt', $item));
    }

    public function framesDirCount(string $item): string
    {
        $path = $this->rootDir.sprintf('/%s/frames', $item);

        return (is_dir($path))
            ? (string) iterator_count(new FilesystemIterator($path))
            : 'n/a';
    }

    public function getMovieSize(string $item): string
    {
        $path = $this->rootDir.sprintf('/%s/plan_movie.gif', $item);

        if (file_exists($path)) {
            $bytes = filesize($path);

            if (false === $bytes || 0 === $bytes) {
                return '0 B';
            }

            $sizes = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
            $factor = (int) floor(log($bytes, 1024));

            return round($bytes / 1024 ** $factor, 2).' '.$sizes[$factor];
        }

        return 'n/a';
    }

    /**
     * Calculate plan results array from raw values.
     *
     * @return array{portals: int, links: int, fields: int, max_keys_needed: int, ap_from_portals: int, ap_from_links: int, ap_from_fields: int, total_ap: int}
     */
    public function calculatePlanResults(int $portals, int $links, int $fields, int $maxKeysNeeded): array
    {
        $apPortals = $portals * self::AP_PER_PORTAL;
        $apLinks = $links * self::AP_PER_LINK;
        $apFields = $fields * self::AP_PER_FIELD;

        return [
            'portals' => $portals,
            'links' => $links,
            'fields' => $fields,
            'max_keys_needed' => $maxKeysNeeded,
            'ap_from_portals' => $apPortals,
            'ap_from_links' => $apLinks,
            'ap_from_fields' => $apFields,
            'total_ap' => $apPortals + $apLinks + $apFields,
        ];
    }

    /**
     * Get portal count from the parsed maxfield data.
     */
    public function getPortalCount(string $path): int
    {
        try {
            $maxField = $this->getMaxField($path);

            return count($maxField->keyPrep->wayPoints ?? []);
        } catch (\Exception) {
            return 0;
        }
    }

    public function getMaxfieldVersion(): int
    {
        return $this->maxfieldVersion;
    }

    /**
     * Parse "Maxfield Plan Results" section from log.txt content.
     * Returns associative array with keys: portals, links, fields, max_keys_needed,
     * ap_from_portals, ap_from_links, ap_from_fields, total_ap
     * or null if section not found.
     *
     * @return array<string, int>|null
     */
    public function parsePlanResults(string $logContent): ?array
    {
        $keyMap = [
            'portals' => 'portals',
            'links' => 'links',
            'fields' => 'fields',
            'max keys needed' => 'max_keys_needed',
            'AP from portals' => 'ap_from_portals',
            'AP from links' => 'ap_from_links',
            'AP from fields' => 'ap_from_fields',
            'TOTAL AP' => 'total_ap',
        ];

        $results = [];

        foreach ($this->getPlanResultsLines($logContent) as $line) {
            if (!str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);

            if (array_key_exists($key, $keyMap)) {
                $results[$keyMap[$key]] = (int) trim($value);
            }
        }

        return [] !== $results ? $results : null;
    }

    /**
     * Returns the trimmed lines between "Maxfield Plan Results:" and the closing separator.
     *
     * @return list<string>
     */
    private function getPlanResultsLines(string $logContent): array
    {
        $lines = [];
        $inResults = false;

        foreach (explode("\n", $logContent) as $line) {
            $trimmed = trim($line);

            if (str_contains($trimmed, 'Maxfield Plan Results:')) {
                $inResults = true;
            } elseif ($inResults && '===============================' === $trimmed) {
                break;
            } elseif ($inResults) {
                $lines[] = $trimmed;
            }
        }

        return $lines;
    }

    public function getPreviewImage(string $item): string
    {
        $path = $this->rootDir.sprintf('/%s/link_map.png', $item);
        $webPath = sprintf('maxfields/%s/link_map.png', $item);

        return file_exists($path) ? $webPath : '';
    }

    public function getWaypointCount(string $item): int
    {
        $path = $this->rootDir.sprintf('/%s/portals.txt', $item);

        if (false === file_exists($path)) {
            return 0;
        }

        $contents = file($path, FILE_IGNORE_NEW_LINES);

        if (false === $contents) {
            throw new UnexpectedValueException('Can not read file in '.$path);
        }

        return count($contents);
    }

    /**
     * TODO Move this somewhere else...
     *
     * @return WaypointMap[]
     */
    public function getWaypointsIdMap(string $item): array
    {
        $path = $this->rootDir.sprintf('/%s/portals_id_map.csv', $item);
        $map = [];
        if (!file_exists($path)) {
            throw new InvalidArgumentException('Can not open '.$path);
        }

        $handle = fopen($path, 'r');

        if (false === $handle) {
            throw new InvalidArgumentException('Can not open '.$path);
        }

        while (false !== ($data = fgetcsv($handle, 1000, ',', '"', escape: '\\'))) {
            $waypoint = new WaypointMap();

            $waypoint->mapNo = (int) $data[0];
            $waypoint->dbId = (int) $data[1];
            $waypoint->guid = (string) $data[2];
            $waypoint->name = (string) $data[3];

            $map[] = $waypoint;
        }

        fclose($handle);

        return $map;
    }
}
