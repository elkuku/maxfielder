<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The Mapbox access token for the maps: the user's own key from the profile page, or the
 * shared default key (MAPBOX_DEFAULT_TOKEN) for users who did not enter one.
 */
class MapboxToken
{
    public function __construct(
        #[Autowire(env: 'MAPBOX_DEFAULT_TOKEN')]
        private readonly string $defaultToken,
    ) {
    }

    public function forUser(?User $user): string
    {
        return $this->getOwnToken($user) ?: $this->defaultToken;
    }

    public function usesSharedToken(?User $user): bool
    {
        return '' === $this->getOwnToken($user);
    }

    private function getOwnToken(?User $user): string
    {
        return trim((string) $user?->getUserParams()->mapboxApiKey);
    }
}
