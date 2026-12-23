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

    public function testJsonBodyIsMergedWithTheQueryParameters(): void
    {
        self::assertSame(
            ['id' => '1', 'name' => 'foo'],
            $this->addBodyParameters('{"name":"foo","_demo":false}', ['contentType' => 'application/json'])
        );
    }

    public function testBodyOfAnotherContentTypeIsNotDecoded(): void
    {
        self::assertSame(['id' => '1'], $this->addBodyParameters('{"name":"foo"}', ['contentType' => 'image/jpeg']));
    }

    public function testBodyReplacesTheParametersWithoutContentType(): void
    {
        self::assertSame(['raw'], $this->addBodyParameters('raw', []));
    }

    private function addBodyParameters(string $body, array $apiHandler): array
    {
        $middleware = new class extends ApiMiddleware {
            public function add(array $parameters, string $body, array $apiHandler): array
            {
                return $this->addBodyParameters($parameters, $body, $apiHandler);
            }
        };

        return $middleware->add(['id' => '1'], $body, $apiHandler);
    }
}
