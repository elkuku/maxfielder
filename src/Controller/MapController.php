<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\MapProvidersEnum;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MapController extends BaseController
{
    #[Route(path: '/map/edit', name: 'map-edit', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(): Response
    {
        if (MapProvidersEnum::leaflet === $this->getUser()?->getUserParams()->mapProvider) {
            return $this->render('leaflet/maps/edit.html.twig');
        }

        return $this->render('maps/edit.html.twig');
    }
}
