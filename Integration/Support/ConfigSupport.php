<?php

declare(strict_types=1);

namespace MauticPlugin\MauticZiplineBundle\Integration\Support;

use Mautic\IntegrationsBundle\Integration\DefaultConfigFormTrait;
use Mautic\IntegrationsBundle\Integration\Interfaces\ConfigFormAuthInterface;
use Mautic\IntegrationsBundle\Integration\Interfaces\ConfigFormInterface;
use MauticPlugin\MauticZiplineBundle\Form\Type\ConfigAuthType;
use MauticPlugin\MauticZiplineBundle\Integration\ZiplineBundleIntegration;

class ConfigSupport extends ZiplineBundleIntegration implements ConfigFormInterface, ConfigFormAuthInterface
{
    use DefaultConfigFormTrait;

    public function getAuthConfigFormName(): string
    {
        return ConfigAuthType::class;
    }
}
