<?php
namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use MauticPlugin\SecondVocativeBundle\Core\DependencyInjection\VocativeServices;
use MauticPlugin\SecondVocativeBundle\SecondLanguage;

return static function (ContainerConfigurator $configurator): void {
    VocativeServices::register($configurator, 'eo', SecondLanguage::class);
};
