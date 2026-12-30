<?php

declare(strict_types=1);

namespace App\Controller;

use App\EventSubscriber\LocaleSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class LocaleController extends BaseController
{
    #[Route('/locale/{locale}', name: 'app_locale', requirements: ['locale' => 'en|de|es'], methods: ['GET'])]
    public function switch(string $locale, Request $request, EntityManagerInterface $entityManager): RedirectResponse
    {
        $request->getSession()->set(LocaleSubscriber::SESSION_KEY, $locale);

        $user = $this->getUser();
        if (null !== $user) {
            $user->setParams(['locale' => $locale] + $user->getParams());
            $entityManager->flush();
        }

        return $this->redirect($this->getSafeReferer($request) ?? $this->generateUrl('default'));
    }

    /**
     * Back to the page the user came from, but only on this site.
     */
    private function getSafeReferer(Request $request): ?string
    {
        $referer = (string) $request->headers->get('referer');

        return str_starts_with($referer, $request->getSchemeAndHttpHost().'/') ? $referer : null;
    }
}
