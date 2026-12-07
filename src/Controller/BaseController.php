<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\String\UnicodeString;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\String\u;

/**
 * @method User|null getUser()
 */
class BaseController extends AbstractController
{
    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [
            'translator' => TranslatorInterface::class,
        ];
    }

    /**
     * @param array<string, string|int|float> $parameters
     */
    protected function trans(string $message, array $parameters = []): string
    {
        $translator = $this->container->get('translator');
        \assert($translator instanceof TranslatorInterface);

        return $translator->trans($message, $parameters);
    }

    /**
     * Adds a flash message in the user's language.
     *
     * @param array<string, string|int|float> $parameters
     */
    protected function addTranslatedFlash(string $type, string $message, array $parameters = []): void
    {
        $this->addFlash($type, $this->trans($message, $parameters));
    }

    protected function getRefererString(Request $request): UnicodeString
    {
        $referer = (string) $request->headers->get('referer');

        return u($referer);
    }

    protected function getInternalReferer(
        Request $request,
        RouterInterface $router
    ): string {
        $referer = $this->getRefererString($request);
        if ($referer->isEmpty()) {
            return '';
        }

        $refererPathInfo = Request::create($referer->toString())->getPathInfo();

        $routeInfos = $router->match($refererPathInfo);

        /** @var string $route */
        $route = $routeInfos['_route'] ?? '';

        return $route;
    }
}
