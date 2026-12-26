<?php

declare(strict_types=1);

namespace App\Service;

use Elkuku\MaxfieldParser\Exception\FileNotFoundException;
use Elkuku\MaxfieldParser\Type\AgentLink;
use Elkuku\MaxfieldParser\Type\Waypoint;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Draws a small preview of a maxfield plan: its fields, links and portals on a plain
 * background, as one SVG for the light and one for the dark theme.
 *
 * It only needs the plan's portals.txt and agent_assignments.csv, so it works for
 * every engine, also when the plots were skipped.
 */
class PreviewImageBuilder
{
    public const array THEMES = ['light', 'dark'];

    private const int SIZE = 200;

    private const int PADDING = 12;

    /**
     * @var array<string, array{background: string, field: string, fieldOpacity: string, link: string, portal: string}>
     */
    private const array COLORS = [
        'light' => [
            'background' => '#ffffff',
            'field' => '#2e9e44',
            'fieldOpacity' => '0.18',
            'link' => '#1a7f37',
            'portal' => '#0b5323',
        ],
        'dark' => [
            'background' => '#212529',
            'field' => '#3ddc63',
            'fieldOpacity' => '0.2',
            'link' => '#4ade80',
            'portal' => '#d1fae5',
        ],
    ];

    private readonly string $rootDir;

    public function __construct(
        private readonly MaxFieldHelper $maxFieldHelper,
        #[Autowire(param: 'kernel.project_dir')]
        string $projectDir,
    ) {
        $this->rootDir = $projectDir.'/public/maxfields';
    }

    /**
     * @return array{light: string, dark: string}|null web paths of the previews, or null if there are none yet
     */
    public function getWebPaths(string $item): ?array
    {
        if (!$this->hasPreviews($item)) {
            return null;
        }

        return [
            'light' => sprintf('maxfields/%s/%s', $item, $this->getFileName('light')),
            'dark' => sprintf('maxfields/%s/%s', $item, $this->getFileName('dark')),
        ];
    }

    public function hasPreviews(string $item): bool
    {
        if ('' === $item) {
            return false;
        }

        return array_all(self::THEMES, fn (string $theme): bool => is_file($this->getFilePath($item, $theme)));
    }

    /**
     * Writes the previews unless they exist already.
     *
     * @return bool whether the plan has previews afterwards
     */
    public function buildIfMissing(string $item): bool
    {
        return $this->hasPreviews($item) || $this->build($item);
    }

    /**
     * Writes (or overwrites) the previews.
     *
     * @return bool false when the plan has no portals or links to draw
     */
    public function build(string $item): bool
    {
        if ('' === $item || !is_dir($this->rootDir.'/'.$item)) {
            return false;
        }

        $parser = $this->maxFieldHelper->getParser();

        try {
            $waypoints = $parser->getWayPoints($item);
            $links = $parser->getLinks($item);
        } catch (FileNotFoundException) {
            return false;
        }

        if ([] === $waypoints) {
            return false;
        }

        $filesystem = new Filesystem();

        foreach (self::THEMES as $theme) {
            $filesystem->dumpFile(
                $this->getFilePath($item, $theme),
                $this->renderSvg($waypoints, $links, self::COLORS[$theme])
            );
        }

        return true;
    }

    /**
     * @param non-empty-array<Waypoint>                                                                    $waypoints
     * @param AgentLink[]                                                                                  $links
     * @param array{background: string, field: string, fieldOpacity: string, link: string, portal: string} $colors
     */
    private function renderSvg(array $waypoints, array $links, array $colors): string
    {
        $points = $this->project($waypoints);
        $pairs = $this->getLinkPairs($links, count($points));

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%1$d" height="%1$d">'
            .'<rect width="100%%" height="100%%" fill="%2$s"/>',
            self::SIZE,
            $colors['background']
        );

        $fields = $this->getFields($pairs);
        if ([] !== $fields) {
            $svg .= sprintf('<g fill="%s" fill-opacity="%s">', $colors['field'], $colors['fieldOpacity']);
            foreach ($fields as [$a, $b, $c]) {
                $svg .= sprintf(
                    '<polygon points="%s %s %s"/>',
                    $this->formatPoint($points[$a]),
                    $this->formatPoint($points[$b]),
                    $this->formatPoint($points[$c])
                );
            }
            $svg .= '</g>';
        }

        if ([] !== $pairs) {
            $svg .= sprintf('<g stroke="%s" stroke-width="1.2" stroke-linecap="round">', $colors['link']);
            foreach ($pairs as [$a, $b]) {
                [$x1, $y1] = $points[$a];
                [$x2, $y2] = $points[$b];
                $svg .= sprintf(
                    '<line x1="%s" y1="%s" x2="%s" y2="%s"/>',
                    $this->formatNumber($x1),
                    $this->formatNumber($y1),
                    $this->formatNumber($x2),
                    $this->formatNumber($y2)
                );
            }
            $svg .= '</g>';
        }

        $radius = count($points) > 60 ? 1.6 : 2.6;
        $svg .= sprintf('<g fill="%s">', $colors['portal']);
        foreach ($points as [$x, $y]) {
            $svg .= sprintf(
                '<circle cx="%s" cy="%s" r="%s"/>',
                $this->formatNumber($x),
                $this->formatNumber($y),
                $this->formatNumber($radius)
            );
        }

        return $svg.'</g></svg>'."\n";
    }

    private function getFileName(string $theme): string
    {
        return sprintf('preview-%s.svg', $theme);
    }

    private function getFilePath(string $item, string $theme): string
    {
        return sprintf('%s/%s/%s', $this->rootDir, $item, $this->getFileName($theme));
    }

    /**
     * Maps the portals into the square image, keeping the plan's shape.
     *
     * @param non-empty-array<Waypoint> $waypoints
     *
     * @return list<array{float, float}>
     */
    private function project(array $waypoints): array
    {
        $lats = array_map(static fn (Waypoint $waypoint): float => $waypoint->lat, $waypoints);
        $lons = array_map(static fn (Waypoint $waypoint): float => $waypoint->lon, $waypoints);

        $minLat = min($lats);
        $maxLat = max($lats);
        $minLon = min($lons);
        $maxLon = max($lons);

        // One degree of longitude gets shorter away from the equator.
        $lonFactor = cos(deg2rad(($minLat + $maxLat) / 2));

        $width = ($maxLon - $minLon) * $lonFactor;
        $height = $maxLat - $minLat;
        $span = max($width, $height);

        $drawable = self::SIZE - 2 * self::PADDING;
        $scale = $span > 0 ? $drawable / $span : 0.0;

        // Center the plan in the image.
        $offsetX = self::PADDING + ($drawable - $width * $scale) / 2;
        $offsetY = self::PADDING + ($drawable - $height * $scale) / 2;

        $points = [];
        foreach ($waypoints as $waypoint) {
            $points[] = [
                $offsetX + ($waypoint->lon - $minLon) * $lonFactor * $scale,
                $offsetY + ($maxLat - $waypoint->lat) * $scale,
            ];
        }

        return $points;
    }

    /**
     * @param AgentLink[] $links
     *
     * @return list<array{int, int}> unique portal pairs, smaller number first
     */
    private function getLinkPairs(array $links, int $portalCount): array
    {
        $pairs = [];

        foreach ($links as $link) {
            $a = min($link->originNum, $link->destinationNum);
            $b = max($link->originNum, $link->destinationNum);

            if ($a === $b || $a < 0 || $b >= $portalCount) {
                continue;
            }

            $pairs[$a.'-'.$b] = [$a, $b];
        }

        return array_values($pairs);
    }

    /**
     * A field is three portals that are all linked to each other.
     *
     * @param list<array{int, int}> $pairs
     *
     * @return list<array{int, int, int}>
     */
    private function getFields(array $pairs): array
    {
        $neighbours = [];
        foreach ($pairs as [$a, $b]) {
            $neighbours[$a][$b] = true;
            $neighbours[$b][$a] = true;
        }

        $fields = [];
        foreach ($pairs as [$a, $b]) {
            foreach (array_keys($neighbours[$a]) as $c) {
                // Count each triangle once: from its edge between the two smallest numbers.
                if ($c > $b && isset($neighbours[$b][$c])) {
                    $fields[] = [$a, $b, $c];
                }
            }
        }

        return $fields;
    }

    /**
     * @param array{float, float} $point
     */
    private function formatPoint(array $point): string
    {
        return $this->formatNumber($point[0]).','.$this->formatNumber($point[1]);
    }

    private function formatNumber(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }
}
