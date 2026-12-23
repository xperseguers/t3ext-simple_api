<?php

declare(strict_types=1);

namespace Causal\SimpleApi\Tests\Functional;

use Causal\SimpleApi\Tests\Functional\Fixtures\EchoHandler;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class ApiMiddlewareTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['typo3conf/ext/simple_api'];

    protected array $configurationToUseInTestInstance = [
        'EXTENSIONS' => [
            'simple_api' => [
                'siteIdentifier' => 'api',
            ],
        ],
        'EXTCONF' => [
            'simple_api' => [
                'apiHandlers' => [
                    ['route' => '/echo', 'class' => EchoHandler::class],
                    ['route' => '/secret', 'class' => EchoHandler::class, 'restricted' => true],
                    ['route' => '/demo-documentation', 'class' => EchoHandler::class],
                ],
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->getConnectionPool()
            ->getConnectionForTable('pages')
            ->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'slug' => '/', 'doktype' => 1, 'is_siteroot' => 1]);

        $path = Environment::getConfigPath() . '/sites/api';
        GeneralUtility::mkdir_deep($path);
        file_put_contents($path . '/config.yaml', <<<YAML
            rootPageId: 1
            base: 'http://localhost/api/'
            languages:
              -
                languageId: 0
                title: English
                locale: en_US.UTF-8
                base: /
                flag: us
            YAML);
    }

    public function testRequestIsRoutedToTheHandler(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/api/echo/12'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['route' => '/echo', 'subroute' => '12', 'authenticated' => false],
            json_decode((string)$response->getBody(), true)
        );
    }

    public function testUnknownRouteIsNotFound(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/api/unknown'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testRestrictedRouteIsForbiddenWithoutAuthentication(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/api/secret'));

        self::assertSame(403, $response->getStatusCode());
    }

    public function testRootShowsTheListOfRoutes(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/api/'));
        $body = (string)$response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('The following routes are registered:', $body);
        self::assertStringContainsString('>/echo</a>', $body);
    }

    public function testDocumentationOfARouteIsRendered(): void
    {
        $response = $this->executeFrontendSubRequest(
            (new InternalRequest('http://localhost/api/'))->withQueryParameter('op', '/demo-documentation')
        );
        $body = (string)$response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('<h2>/demo-documentation</h2>', $body);
        // Rendered by partial "Method" and the view helpers of this extension
        self::assertStringContainsString('id="demo-documentation"', $body);
        self::assertStringContainsString('This request returns a list of objects.', $body);
    }
}
