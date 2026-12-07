<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\MapboxToken;
use PHPUnit\Framework\TestCase;

final class MapboxTokenTest extends TestCase
{
    public function testUsesTheUsersOwnToken(): void
    {
        $user = new User()->setParams(['mapboxApiKey' => ' pk.own ']);
        $mapboxToken = new MapboxToken('pk.shared');

        $this->assertSame('pk.own', $mapboxToken->forUser($user));
        $this->assertFalse($mapboxToken->usesSharedToken($user));
    }

    public function testFallsBackToTheSharedToken(): void
    {
        $mapboxToken = new MapboxToken('pk.shared');

        $this->assertSame('pk.shared', $mapboxToken->forUser(new User()));
        $this->assertTrue($mapboxToken->usesSharedToken(new User()));
        $this->assertSame('pk.shared', $mapboxToken->forUser(null));
        $this->assertTrue($mapboxToken->usesSharedToken(null));
    }
}
