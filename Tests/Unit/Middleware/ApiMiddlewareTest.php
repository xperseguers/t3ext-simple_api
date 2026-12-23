<?php

declare(strict_types=1);

namespace Causal\SimpleApi\Tests\Unit\Middleware;

use Causal\SimpleApi\Middleware\ApiMiddleware;
use PHPUnit\Framework\TestCase;

final class ApiMiddlewareTest extends TestCase
{
    public function testReservedParametersSentByTheClientAreRemoved(): void
    {
        $middleware = new class extends ApiMiddleware {
            public function filter(array $parameters): array
            {
                return $this->removeReservedParameters($parameters);
            }
        };

        self::assertSame(
            ['id' => '1', 0 => 'a'],
            $middleware->filter(['id' => '1', '_authenticated' => '1', '_demo' => '0', 0 => 'a'])
        );
    }
}
