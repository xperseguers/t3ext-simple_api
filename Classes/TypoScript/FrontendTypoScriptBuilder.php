<?php

declare(strict_types=1);

namespace Causal\SimpleApi\TypoScript;

use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\PhpFrontend;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScript;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScriptFactory;
use TYPO3\CMS\Core\TypoScript\IncludeTree\SysTemplateRepository;
use TYPO3\CMS\Core\Utility\RootlineUtility;

/**
 * Builds the TypoScript of the root page of a site for requests being handled before
 * the page is resolved (e.g., AJAX middlewares). TYPO3 v13+ only.
 */
class FrontendTypoScriptBuilder
{
    public function __construct(
        protected readonly FrontendTypoScriptFactory $frontendTypoScriptFactory,
        protected readonly SysTemplateRepository $sysTemplateRepository,
        #[Autowire(service: 'cache.typoscript')]
        protected readonly PhpFrontend $typoScriptCache,
    ) {}

    public function build(ServerRequestInterface $request): FrontendTypoScript
    {
        /** @var Site $site */
        $site = $request->getAttribute('site');
        $rootLine = (new RootlineUtility($site->getRootPageId()))->get();
        ksort($rootLine);
        $sysTemplateRows = $this->sysTemplateRepository->getSysTemplateRowsByRootline($rootLine, $request);
        $expressionMatcherVariables = [
            'request' => $request,
            'pageId' => $site->getRootPageId(),
            'page' => $rootLine[array_key_last($rootLine)] ?? [],
            'fullRootLine' => $rootLine,
            'localRootLine' => $rootLine,
            'site' => $site,
            'siteLanguage' => $request->getAttribute('language'),
        ];
        $frontendTypoScript = $this->frontendTypoScriptFactory->createSettingsAndSetupConditions(
            $site,
            $sysTemplateRows,
            $expressionMatcherVariables,
            $this->typoScriptCache
        );
        return $this->frontendTypoScriptFactory->createSetupConfigOrFullSetup(
            true,
            $frontendTypoScript,
            $site,
            $sysTemplateRows,
            $expressionMatcherVariables,
            '0',
            $this->typoScriptCache,
            $request
        );
    }
}
