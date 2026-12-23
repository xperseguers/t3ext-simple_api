<?php

declare(strict_types=1);

use Causal\SimpleApi\TypoScript\FrontendTypoScriptBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    // Used by the middleware to provide TypoScript to the request
    $services->set(FrontendTypoScriptBuilder::class)
        ->public();
};
