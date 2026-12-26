<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Exception\KeyImportException;
use App\Service\IngressHelper;
use App\Service\WayPointHelper;
use App\Type\WaypointMap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IngressHelperTest extends TestCase
{
    private IngressHelper $helper;

    protected function setUp(): void
    {
        $wayPointHelper = new WayPointHelper('/tmp/test', 'https://intel.ingress.com/intel');
        $this->helper = new IngressHelper($wayPointHelper);
    }

    public function testParseKeysStringWithNewlines(): void
    {
        $input = "Header\tCol2\tCol3\tCol4\tCol5\n"
            ."Portal A\tlink1\tguid1\t3\tcapsule1\n"
            ."Portal B\tlink2\tguid2\t5\tcapsule2";

        $keys = $this->helper->parseKeysString($input);

        $this->assertCount(2, $keys);
        $this->assertSame('Portal A', $keys[0]->name);
        $this->assertSame('link1', $keys[0]->link);
        $this->assertSame('guid1', $keys[0]->guid);
        $this->assertSame(3, $keys[0]->count);
        $this->assertSame('capsule1', $keys[0]->capsules);
        $this->assertSame('Portal B', $keys[1]->name);
        $this->assertSame(5, $keys[1]->count);
    }

    public function testParseKeysStringWithCarriageReturnNewlines(): void
    {
        $input = "Header\tCol2\tCol3\tCol4\tCol5\r\n"
            ."Portal C\tlink3\tguid3\t7\tcapsule3\r\n"
            ."Portal D\tlink4\tguid4\t2\tcapsule4";

        $keys = $this->helper->parseKeysString($input);

        $this->assertCount(2, $keys);
        $this->assertSame('Portal C', $keys[0]->name);
        $this->assertSame('guid3', $keys[0]->guid);
        $this->assertSame('Portal D', $keys[1]->name);
    }

    public function testParseKeysStringCleansNames(): void
    {
        $input = "Header\tCol2\tCol3\tCol4\tCol5\n"
            ."Café, Niño.\tlink\tguid\t1\tcap";

        $keys = $this->helper->parseKeysString($input);

        $this->assertSame('Cafe Ninio', $keys[0]->name);
    }

    public function testParseKeysStringThrowsOnInvalidData(): void
    {
        $this->expectException(KeyImportException::class);
        $this->expectExceptionMessageIsOrContains('Line {line} has {columns} tab separated columns');

        $input = "Header\tCol2\n"
            ."only\ttwo\tcolumns";

        $this->helper->parseKeysString($input);
    }

    public function testParseKeysStringEmptyReturnsEmpty(): void
    {
        $input = "Header\tCol2\tCol3\tCol4\tCol5";

        $keys = $this->helper->parseKeysString($input);

        $this->assertCount(0, $keys);
    }

    public function testGetExistingKeysForMaxfield(): void
    {
        $wp1 = new WaypointMap();
        $wp1->mapNo = 0;
        $wp1->dbId = 1;
        $wp1->guid = 'guid1';
        $wp1->name = 'Portal A';

        $wp2 = new WaypointMap();
        $wp2->mapNo = 1;
        $wp2->dbId = 2;
        $wp2->guid = 'guid3';
        $wp2->name = 'Portal C';

        $keysString = "Header\tCol2\tCol3\tCol4\tCol5\n"
            ."Portal A\tlink1\tguid1\t3\tcap1\n"
            ."Portal B\tlink2\tguid2\t5\tcap2\n"
            ."Portal C\tlink3\tguid3\t7\tcap3";

        $result = $this->helper->getExistingKeysForMaxfield([$wp1, $wp2], $this->helper->parseKeysString($keysString));

        $this->assertCount(2, $result);
        $this->assertSame('guid1', $result[0]->guid);
        $this->assertSame('guid3', $result[1]->guid);
    }

    public function testGetExistingKeysForMaxfieldNoMatches(): void
    {
        $wp = new WaypointMap();
        $wp->mapNo = 0;
        $wp->dbId = 1;
        $wp->guid = 'no-match';
        $wp->name = 'No Match';

        $keysString = "Header\tCol2\tCol3\tCol4\tCol5\n"
            ."Portal A\tlink1\tguid1\t3\tcap1";

        $result = $this->helper->getExistingKeysForMaxfield([$wp], $this->helper->parseKeysString($keysString));

        $this->assertCount(0, $result);
    }

    public function testParseKeysStringSkipsEmptyLines(): void
    {
        $input = "Header\tCol2\tCol3\tCol4\tCol5\n"
            ."Portal A\tlink1\tguid1\t3\tcapsule1\n\n";

        $this->assertCount(1, $this->helper->parseKeysString($input));
    }

    public function testParseKExportWithKeyDetails(): void
    {
        $input = json_encode([
            ['guid' => 'guid1', 'title' => 'Portal A', 'keyInfo' => ['total' => 4, 'atHand' => 1, 'capsules' => ['ABC123' => 2, 'DEF456' => 1]]],
            ['guid' => 'guid2', 'title' => 'No keys'],
            ['guid' => 'guid3', 'keyInfo' => ['total' => 1]],
        ], JSON_THROW_ON_ERROR);

        $keys = $this->helper->parseKeysString($input);

        $this->assertCount(2, $keys);
        $this->assertSame('guid1', $keys[0]->guid);
        $this->assertSame('Portal A', $keys[0]->name);
        $this->assertSame(4, $keys[0]->count);
        $this->assertSame(1, $keys[0]->atHand);
        $this->assertSame('ABC123 ×2, DEF456 ×1', $keys[0]->capsules);
        $this->assertSame('guid3', $keys[1]->guid);
        $this->assertSame(1, $keys[1]->count);
        $this->assertSame('', $keys[1]->capsules);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidInputProvider(): iterable
    {
        yield 'empty' => ['  ', 'Paste the key export first.'];
        yield 'broken JSON' => ['[{"guid": "a"', 'The text looks like JSON but can not be read'];
        yield 'JSON object without keys' => ['{"agent": "a", "mods": {}}', 'The KInventory export has no keys.'];
        yield 'JSON list of numbers' => ['[1, 2]', 'The JSON is not a key export.'];
        yield 'empty KExport list' => ['[]', 'The JSON is not a key export.'];
        yield 'no key data' => ['[{"guid": "a", "title": "A"}]', 'The export has no key data.'];
        yield 'no GUID' => ['[{"title": "A", "keyInfo": {"total": 1}}]', 'The portals in the export have no GUID.'];
        yield 'CSV' => ["guid,title,keyInfo\n\"a\",\"A\",\"{}\"", 'This is a CSV export.'];
        yield 'random text' => ['hello', 'This is not a key export.'];
    }

    #[DataProvider('invalidInputProvider')]
    public function testParseKeysStringExplainsInvalidInput(string $input, string $message): void
    {
        $this->expectException(KeyImportException::class);
        $this->expectExceptionMessageIsOrContains($message);

        $this->helper->parseKeysString($input);
    }

    public function testParseKInventoryExport(): void
    {
        $input = json_encode([
            'agent' => 'Someone',
            'keys' => [
                ['guid' => 'guid1', 'title' => 'Loco Max', 'lat' => 0.87, 'lng' => -79.85, 'total' => 139, 'atHand' => 9, 'capsules' => ['Red capsule' => 100, 'C0FFEE12' => 30]],
                ['guid' => 'guid2', 'title' => 'Mural', 'lat' => 0.87, 'lng' => -79.84, 'total' => 4],
            ],
            'mods' => ['HEATSINK' => 3],
        ], JSON_THROW_ON_ERROR);

        $keys = $this->helper->parseKeysString($input);

        $this->assertCount(2, $keys);
        $this->assertSame('guid1', $keys[0]->guid);
        $this->assertSame('Loco Max', $keys[0]->name);
        $this->assertSame(139, $keys[0]->count);
        $this->assertSame(9, $keys[0]->atHand);
        $this->assertSame('Red capsule ×100, C0FFEE12 ×30', $keys[0]->capsules);
        $this->assertSame(4, $keys[1]->count);
        $this->assertNull($keys[1]->atHand);
        $this->assertSame('', $keys[1]->capsules);
    }

    public function testLineErrorNamesLineAndColumns(): void
    {
        try {
            $this->helper->parseKeysString("H\tH\tH\tH\tH\nA\tl\tg\t1\tc\nonly\ttwo");
            $this->fail('No exception');
        } catch (KeyImportException $keyImportException) {
            $this->assertSame(['line' => 3, 'columns' => 2], $keyImportException->parameters);
        }
    }
}
