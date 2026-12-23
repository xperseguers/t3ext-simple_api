<?php

declare(strict_types=1);

namespace Causal\SimpleApi\Tests\Unit\Service;

use Causal\SimpleApi\Service\HandlerService;
use PHPUnit\Framework\TestCase;

final class HandlerServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['simple_api'] = [
            'apiHandlers' => [
                ['route' => '/news', 'class' => 'NewsHandler'],
                ['route' => '/login', 'class' => 'LoginHandler', 'methods' => 'POST'],
            ],
            'apiPatternHandlers' => [
                ['route' => '/item/[0-9]+', 'class' => 'ItemHandler'],
            ],
        ];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_CONF_VARS']);
        parent::tearDown();
    }

    public function testEmptyRouteHasNoHandler(): void
    {
        self::assertNull(HandlerService::decodeHandler(''));
        self::assertNull(HandlerService::decodeHandler('/'));
    }

    public function testRouteMatchesItselfAndItsSubroutes(): void
    {
        self::assertSame('NewsHandler', HandlerService::decodeHandler('/news')['class'] ?? null);
        self::assertSame('NewsHandler', HandlerService::decodeHandler('/news/12')['class'] ?? null);
    }

    public function testRouteDoesNotMatchOnPrefixOnly(): void
    {
        self::assertNull(HandlerService::decodeHandler('/newsletter'));
    }

    public function testMethodsDefaultToGet(): void
    {
        self::assertSame('GET', HandlerService::decodeHandler('/news')['methods'] ?? null);
        self::assertSame('POST', HandlerService::decodeHandler('/login')['methods'] ?? null);
    }

    public function testPatternHandlerIsFlagged(): void
    {
        $handler = HandlerService::decodeHandler('/item/42');

        self::assertSame('ItemHandler', $handler['class'] ?? null);
        self::assertTrue($handler['hasPattern'] ?? false);
    }
}
