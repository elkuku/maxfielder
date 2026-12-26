<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\User;
use App\Service\MapboxToken;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Attribute\AsTwigFunction;

class MapboxExtension
{
    public function __construct(
        private readonly MapboxToken $mapboxToken,
        private readonly Security $security,
    ) {
    }

    /**
     * The Mapbox access token for the current user's maps.
     */
    #[AsTwigFunction(name: 'mapboxToken')]
    public function mapboxToken(): string
    {
        return $this->mapboxToken->forUser($this->getUser());
    }

    /**
     * Whether the current user's maps use the shared default key.
     */
    #[AsTwigFunction(name: 'mapboxUsesSharedKey')]
    public function mapboxUsesSharedKey(): bool
    {
        return $this->mapboxToken->usesSharedToken($this->getUser());
    }

    private function getUser(): ?User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : null;
    }
}
