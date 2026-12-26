<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * The language a user picked is kept in the session (and in the user's settings, so it
 * comes back on the next login). Without a choice the browser language is used.
 */
class LocaleSubscriber
{
    public const string SESSION_KEY = '_locale';

    /**
     * Runs before Symfony's LocaleListener (priority 16), which then uses the _locale
     * attribute instead of the Accept-Language header.
     */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if ($request->attributes->has('_locale') || !$request->hasPreviousSession()) {
            return;
        }

        $locale = $request->getSession()->get(self::SESSION_KEY);

        if (is_string($locale) && '' !== $locale) {
            $request->attributes->set('_locale', $locale);
        }
    }

    #[AsEventListener]
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User || '' === $user->getParam('locale')) {
            return;
        }

        $event->getRequest()->getSession()->set(self::SESSION_KEY, $user->getParam('locale'));
    }
}
