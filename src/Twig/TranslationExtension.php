<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Hands the texts of the JavaScript controllers (the "js" domain) to the page, see assets/lib/i18n.js.
 */
class TranslationExtension
{
    public const string JS_DOMAIN = 'js';

    public const array LANGUAGES = [
        'en' => 'English',
        'de' => 'Deutsch',
        'es' => 'Español',
    ];

    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    #[AsTwigFunction('js_translations')]
    public function jsTranslations(): string
    {
        $messages = $this->translator instanceof TranslatorBagInterface
            ? $this->translator->getCatalogue()->all(self::JS_DOMAIN)
            : [];

        return json_encode((object) $messages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, string> language names by locale, each in its own language
     */
    #[AsTwigFunction('languages')]
    public function languages(): array
    {
        return self::LANGUAGES;
    }
}
