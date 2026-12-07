<?php

declare(strict_types=1);

namespace App\Tests\Parser;

use App\Parser\Type\KExport;
use App\Parser\Type\MultiExportJson;
use App\Parser\WayPointParser;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class WayPointParserTest extends TestCase
{
    public function testDetectsTheFormat(): void
    {
        $parser = new WayPointParser();

        $this->assertInstanceOf(KExport::class, $parser->detect([['lat' => 1, 'lng' => 2]]));
        $this->assertInstanceOf(MultiExportJson::class, $parser->detect(['nonsense', ['coordinates' => ['lat' => 1, 'lng' => 2]]]));
    }

    public function testDetectThrowsForUnknownData(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessageIsOrContains('Unknown format');

        new WayPointParser()->detect([['foo' => 'bar']]);
    }
}
