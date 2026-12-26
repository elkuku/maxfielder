<?php

declare(strict_types=1);

namespace App\Form;

use App\Enum\MapBoxProfilesEnum;
use App\Enum\MapBoxStylesEnum;
use App\Enum\MapProvidersEnum;
use App\Enum\MaxfieldEngineEnum;
use App\Settings\UserSettings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * @extends AbstractType<UserSettings>
 */
class ProfileFormType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('agentName', null, [
                'required' => false,
                'empty_data' => '',
                'label' => 'Agent name',
            ])
            ->add(
                'lat',
                NumberType::class,
                [
                    'required' => false,
                    'scale' => 7,
                    'attr' => [
                        'min' => -90,
                        'max' => 90,
                        'step' => 0.0000001,
                    ],
                ]
            )
            ->add(
                'lon',
                NumberType::class,
                [
                    'required' => false,
                    'scale' => 7,
                    'attr' => [
                        'min' => -90,
                        'max' => 90,
                        'step' => 0.0000001,
                    ],
                ]
            )
            ->add('zoom')
            ->add(
                'mapboxApiKey',
                null,
                [
                    'label' => 'Your Mapbox access token',
                    'required' => false,
                    'attr' => ['placeholder' => 'pk.…'],
                    'help' => 'Free at mapbox.com: sign up, then copy the "Default public token" from your account page. '
                        .'Without one, the maps use a shared key that everyone shares.',
                ]
            )
            ->add(
                'defaultStyle',
                EnumType::class,
                [
                    'class' => MapBoxStylesEnum::class,
                    'choice_label' => fn (MapBoxStylesEnum $category): string => str_replace('_', ' ', $category->name),
                ]
            )
            ->add(
                'defaultProfile',
                EnumType::class,
                [
                    'class' => MapBoxProfilesEnum::class,
                ]
            )
            ->add(
                'mapProvider',
                EnumType::class,
                [
                    'class' => MapProvidersEnum::class,
                    'label' => 'Map provider',
                    'empty_data' => MapProvidersEnum::mapbox->value,
                    'choice_label' => fn (MapProvidersEnum $element): string => ucfirst($element->name),
                ]
            )
            ->add(
                'maxfieldEngine',
                EnumType::class,
                [
                    'class' => MaxfieldEngineEnum::class,
                    'choice_label' => fn (MaxfieldEngineEnum $element): string => ucfirst($element->name),
                ]
            )
            ->add(
                'dockerContainer',
                null,
                [
                    'required' => false,
                    'empty_data' => '',
                    'label' => 'Docker Container ID',
                    'help' => 'Leave empty to use the default maxfield image.',
                ]
            );
    }
}
