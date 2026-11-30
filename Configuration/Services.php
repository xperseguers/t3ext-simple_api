<?php

declare(strict_types=1);

use Causal\SimpleApi\TypoScript\FrontendTypoScriptBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use TYPO3\CMS\Core\Information\Typo3Version;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    if ((new Typo3Version())->getMajorVersion() >= 13) {
        // Needs TYPO3 v13+ API, used by the middleware to provide TypoScript to the request
        $services->set(FrontendTypoScriptBuilder::class)
            ->public();
    }
};
