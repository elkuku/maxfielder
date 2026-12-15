<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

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

    /**
     * Checks the stateless token, sent as a form field or (by fetch requests) as a header.
     */
    protected function isSubmitTokenValid(Request $request): bool
    {
        return $this->isCsrfTokenValid(
            'submit',
            (string) ($request->headers->get('X-CSRF-Token') ?? $request->request->get('_csrf_token'))
        );
    }
}
