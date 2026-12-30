<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\KeyImportException;
use App\Type\AgentKeyInfo;
use App\Type\WaypointMap;
use JsonException;

/**
 * Reads the keys an agent has, as pasted on the play page. These formats work:
 *
 * - the JSON file of the IITC plugin KInventory, exported with "Keys":
 *   {"keys": [{"guid": "…", "title": "…", "total": 3, "atHand": 1, "capsules": {"Capsule name": 2}}]}
 * - the JSON of the IITC plugin KExport, exported with "Keys" or "Key Details":
 *   [{"guid": "…", "title": "…", "keyInfo": {"total": 3, "atHand": 1, "capsules": {"ABCD1234": 2}}}]
 * - a tab separated list with a header line and the columns name, link, GUID, count, capsules
 */
readonly class IngressHelper
{
    private const int TABLE_COLUMNS = 5;

    public function __construct(
        private WayPointHelper $wayPointHelper,
    ) {
    }

    /**
     * @return list<AgentKeyInfo>
     *
     * @throws KeyImportException when the text can't be read
     */
    public function parseKeysString(string $string): array
    {
        $string = trim($string);

        if ('' === $string) {
            throw new KeyImportException('Paste the key export first.');
        }

        if (str_starts_with($string, '[') || str_starts_with($string, '{')) {
            return $this->parseJson($string);
        }

        return $this->parseKeysTable($string);
    }

    /**
     * @param WaypointMap[]      $waypoints
     * @param list<AgentKeyInfo> $keys
     *
     * @return list<AgentKeyInfo> the keys for the given waypoints
     */
    public function getExistingKeysForMaxfield(array $waypoints, array $keys): array
    {
        $existingKeys = [];

        foreach ($waypoints as $waypoint) {
            foreach ($keys as $key) {
                if ($key->guid === $waypoint->guid) {
                    $existingKeys[] = $key;
                }
            }
        }

        return $existingKeys;
    }

    /**
     * @return list<AgentKeyInfo>
     */
    private function parseJson(string $string): array
    {
        try {
            $data = json_decode($string, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new KeyImportException('The text looks like JSON but can not be read ({error}). Copy the whole export.', ['error' => $jsonException->getMessage()]);
        }

        if (!is_array($data)) {
            throw new KeyImportException('The JSON is not a key export. Use the export of KInventory or KExport.');
        }

        if (array_is_list($data)) {
            // KExport: a list of portals, the ones with keys have "keyInfo".
            return $this->readEntries($data, 'keyInfo', 'The export has no key data. In KExport, tick "Keys" or "Key Details" and export again. The inventory needs C.O.R.E.');
        }

        // KInventory: {"keys": [...], "resonators": {...}, ...}
        if (!is_array($data['keys'] ?? null) || !array_is_list($data['keys'])) {
            throw new KeyImportException('The KInventory export has no keys. In its Export tab, tick "Keys" and export again.');
        }

        return $this->readEntries($data['keys'], null, 'The KInventory export has no keys. In its Export tab, tick "Keys" and export again.');
    }

    /**
     * @param list<mixed> $entries
     * @param string|null $infoField the field that holds "total" and "capsules", or null when they are in the entry
     *
     * @return list<AgentKeyInfo>
     */
    private function readEntries(array $entries, ?string $infoField, string $noKeysMessage): array
    {
        $keys = [];

        foreach ($entries as $entry) {
            $key = $this->readEntry($entry, $infoField);
            if ($key instanceof AgentKeyInfo) {
                $keys[] = $key;
            }
        }

        if ([] !== $keys) {
            return $keys;
        }

        if (!array_any($entries, static fn (mixed $entry): bool => is_array($entry))) {
            throw new KeyImportException('The JSON is not a key export. Use the export of KInventory or KExport.');
        }

        if (array_all($entries, fn (mixed $entry): bool => null === $this->readGuid($entry))) {
            throw new KeyImportException('The portals in the export have no GUID. Export them again, KInventory and KExport always include it.');
        }

        throw new KeyImportException($noKeysMessage);
    }

    /**
     * @return AgentKeyInfo|null null for portals without keys
     */
    private function readEntry(mixed $entry, ?string $infoField): ?AgentKeyInfo
    {
        $guid = $this->readGuid($entry);
        if (null === $guid || !is_array($entry)) {
            return null;
        }

        $info = null === $infoField ? $entry : ($entry[$infoField] ?? null);
        if (!is_array($info) || !array_key_exists('total', $info)) {
            return null;
        }

        return $this->createKeyInfo($guid, $entry['title'] ?? null, $info);
    }

    private function readGuid(mixed $entry): ?string
    {
        $guid = is_array($entry) ? ($entry['guid'] ?? null) : null;

        return is_string($guid) && '' !== $guid ? $guid : null;
    }

    /**
     * @param array<mixed> $info "total" and, in the detailed exports, "atHand" and "capsules"
     */
    private function createKeyInfo(string $guid, mixed $title, array $info): AgentKeyInfo
    {
        $key = new AgentKeyInfo();
        $key->guid = $guid;
        $key->name = is_string($title) ? $this->wayPointHelper->cleanName($title) : '';
        $key->link = '';
        $key->count = is_numeric($info['total']) ? (int) $info['total'] : 0;
        $key->atHand = is_numeric($info['atHand'] ?? null) ? (int) $info['atHand'] : null;
        $key->capsules = $this->formatCapsules($info['capsules'] ?? null);

        return $key;
    }

    /**
     * Both write the capsules as {"capsule name or id": count}.
     */
    private function formatCapsules(mixed $capsules): string
    {
        if (!is_array($capsules) || [] === $capsules) {
            return '';
        }

        $parts = [];
        foreach ($capsules as $capsule => $count) {
            $parts[] = sprintf('%s ×%s', $capsule, is_scalar($count) ? (string) $count : '?');
        }

        return implode(', ', $parts);
    }

    /**
     * @return list<AgentKeyInfo>
     */
    private function parseKeysTable(string $string): array
    {
        $lines = preg_split('/\R/', $string);
        $lines = false === $lines ? [] : $lines;

        $this->checkTableHeader($lines[0] ?? '');

        $keys = [];

        // The first line holds the column titles.
        for ($i = 1, $iMax = count($lines); $i < $iMax; ++$i) {
            if ('' !== trim($lines[$i])) {
                $keys[] = $this->readTableRow($lines[$i], $i + 1);
            }
        }

        return $keys;
    }

    private function checkTableHeader(string $header): void
    {
        if (str_contains($header, "\t")) {
            return;
        }

        if (str_contains($header, ',') && str_contains(strtolower($header), 'guid')) {
            throw new KeyImportException('This is a CSV export. In KExport, choose JSON as the format and export again, or use the export of KInventory.');
        }

        throw new KeyImportException('This is not a key export. Load the export file of KInventory, or paste the JSON output of KExport.');
    }

    private function readTableRow(string $line, int $lineNumber): AgentKeyInfo
    {
        $data = explode("\t", $line);
        if (self::TABLE_COLUMNS !== count($data)) {
            throw new KeyImportException('Line {line} has {columns} tab separated columns, the key list needs 5: name, link, GUID, count, capsules.', ['line' => $lineNumber, 'columns' => count($data)]);
        }

        $key = new AgentKeyInfo();
        $key->name = $this->wayPointHelper->cleanName($data[0]);
        $key->link = $data[1];
        $key->guid = trim($data[2]);
        $key->count = (int) $data[3];
        $key->capsules = trim($data[4]);

        return $key;
    }
}
