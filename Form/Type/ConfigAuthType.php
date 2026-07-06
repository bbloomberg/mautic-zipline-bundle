<?php

declare(strict_types=1);

namespace MauticPlugin\MauticZiplineBundle\Form\Type;

use MauticPlugin\MauticZiplineBundle\Validator\Constraints\Connection;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ConfigAuthType extends AbstractType
{
    public const ACCESS_TOKEN = 'access_token';
    public const INSTANCE_URL = 'instance_url';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(
            self::INSTANCE_URL,
            UrlType::class,
            [
                'label'      => 'mautic.zipline.instance_url',
                'label_attr' => ['class' => 'control-label'],
                'required'   => true,
                'attr'       => [
                    'class'   => 'form-control',
                    'tooltip' => 'mautic.zipline.instance_url.tooltip',
                ],
            ]
        );

        $builder->add(
            self::ACCESS_TOKEN,
            TextType::class,
            [
                'label'      => 'mautic.zipline.access_token',
                'label_attr' => ['class' => 'control-label'],
                'required'   => true,
                'attr'       => [
                    'class'   => 'form-control',
                    'tooltip' => 'mautic.zipline.access_token.tooltip',
                ],
                'constraints' => [
                    new Connection(),
                ],
            ]
        );
    }

    public function configureOptions(OptionsResolver $optionsResolver): void
    {
        $optionsResolver->setDefaults(
            [
                'integration' => null,
            ]
        );
    }
}
