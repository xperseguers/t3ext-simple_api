<?php

declare(strict_types=1);

namespace Causal\SimpleApi\Tests\Functional\Fixtures;

use Causal\SimpleApi\Controller\AbstractHandler;

final class EchoHandler extends AbstractHandler
{
    public function handle(string $route, string $subroute = '', array $parameters = []): ?array
    {
        return [
            'route' => $route,
            'subroute' => $subroute,
            'authenticated' => $parameters['_authenticated'],
        ];
    }
}
