<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Form\ProfileFormType;
use App\Service\UserSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class UserController extends BaseController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserSettingsProvider $userSettingsProvider,
    ) {
    }

    #[Route('/profile', name: 'app_profile', methods: ['GET', 'POST'])]
    #[IsGranted(UserRole::USER->value)]
    public function profile(
        Request $request,
    ): Response {
        $user = $this->getUser();
        $form = $this->createForm(ProfileFormType::class, $this->userSettingsProvider->forUser($user))
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array<string> $params */
            $params = (array) $form->getData();
            // Keep settings that are not on the form, like the language.
            $user?->setParams($params + ($user?->getParams() ?? []));

            $this->entityManager->flush();

            $this->addTranslatedFlash('success', 'User data have been saved.');

            return $this->redirectToRoute('default');
        }

        return $this->render('user/profile.html.twig', [
            'form' => $form,
        ]);
    }
}
