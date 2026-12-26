<?php

declare(strict_types=1);

namespace App\Tests\Parser\Type;

use App\Entity\Waypoint;
use App\Parser\Type\KExport;
use PHPUnit\Framework\TestCase;

final class KExportTest extends TestCase
{
    public function testCreateWayPoint(): void
    {
        $waypoint = new KExport()->createWayPoint([
            'guid' => 'abc-123',
            'title' => 'Portal Alpha',
            'lat' => 48.123,
            'lng' => 11.456,
            'image' => 'http://example.com/img.jpg',
        ]);

        $this->assertInstanceOf(Waypoint::class, $waypoint);
        $this->assertSame('abc-123', $waypoint->getGuid());
        $this->assertSame('Portal Alpha', $waypoint->getName());
        $this->assertEqualsWithDelta(48.123, $waypoint->getLat(), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(11.456, $waypoint->getLon(), PHP_FLOAT_EPSILON);
        $this->assertSame('http://example.com/img.jpg', $waypoint->getImage());
    }

    public function testCreateWayPointAcceptsNumericStringsAndNoImage(): void
    {
        $waypoint = new KExport()->createWayPoint(['guid' => 'g', 'title' => 't', 'lat' => '1.5', 'lng' => '2']);

        $this->assertInstanceOf(Waypoint::class, $waypoint);
        $this->assertEqualsWithDelta(1.5, $waypoint->getLat(), PHP_FLOAT_EPSILON);
        $this->assertSame('', $waypoint->getImage());
    }

    public function testCreateWayPointReturnsNullForIncompletePortals(): void
    {
        $parser = new KExport();

        $this->assertNull($parser->createWayPoint(['guid' => '', 'title' => 'No Guid', 'lat' => 1.0, 'lng' => 2.0]));
        $this->assertNull($parser->createWayPoint(['guid' => 'g', 'title' => '', 'lat' => 1.0, 'lng' => 2.0]));
        $this->assertNull($parser->createWayPoint(['guid' => 'g', 'title' => 't', 'lat' => 'north', 'lng' => 2.0]));
    }

    public function testSupports(): void
    {
        $parser = new KExport();

        $this->assertTrue($parser->supports(['lat' => 1.0, 'lng' => 2.0]));
        $this->assertFalse($parser->supports(['coordinates' => ['lat' => 1.0, 'lng' => 2.0]]));
        $this->assertSame('KExport', $parser->getLabel());
    }
}
