<?php

declare(strict_types=1);

namespace App\Tests\Parser\Type;

use App\Entity\Waypoint;
use App\Parser\Type\MultiExportJson;
use PHPUnit\Framework\TestCase;

final class MultiExportJsonTest extends TestCase
{
    public function testCreateWayPoint(): void
    {
        $waypoint = new MultiExportJson()->createWayPoint([
            'guid' => 'abc-123',
            'title' => 'Portal Alpha',
            'coordinates' => ['lat' => 48.123, 'lng' => 11.456],
            'image' => 'http://example.com/img.jpg',
        ]);

        $this->assertInstanceOf(Waypoint::class, $waypoint);
        $this->assertSame('abc-123', $waypoint->getGuid());
        $this->assertSame('Portal Alpha', $waypoint->getName());
        $this->assertEqualsWithDelta(48.123, $waypoint->getLat(), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(11.456, $waypoint->getLon(), PHP_FLOAT_EPSILON);
        $this->assertSame('http://example.com/img.jpg', $waypoint->getImage());
    }

    public function testCreateWayPointReturnsNullForIncompletePortals(): void
    {
        $parser = new MultiExportJson();

        $this->assertNull($parser->createWayPoint(['guid' => '', 'title' => 't', 'coordinates' => ['lat' => 1.0, 'lng' => 2.0]]));
        $this->assertNull($parser->createWayPoint(['guid' => 'g', 'title' => '', 'coordinates' => ['lat' => 1.0, 'lng' => 2.0]]));
        $this->assertNull($parser->createWayPoint(['guid' => 'g', 'title' => 't', 'coordinates' => ['lat' => 1.0]]));
    }

    public function testSupports(): void
    {
        $parser = new MultiExportJson();

        $this->assertTrue($parser->supports(['coordinates' => ['lat' => 1.0, 'lng' => 2.0]]));
        $this->assertFalse($parser->supports(['lat' => 1.0, 'lng' => 2.0]));
        $this->assertSame('Multi Export (JSON)', $parser->getLabel());
    }
}
