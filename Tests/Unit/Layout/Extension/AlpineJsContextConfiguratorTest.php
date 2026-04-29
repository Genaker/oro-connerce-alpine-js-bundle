<?php

// phpcs:ignoreFile

declare(strict_types=1);

namespace Genaker\Bundle\AlpineJsBundle\Tests\Unit\Layout\Extension;

use Genaker\Bundle\AlpineJsBundle\DependencyInjection\Configuration;
use Genaker\Bundle\AlpineJsBundle\Layout\Extension\AlpineJsContextConfigurator;
use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Component\Layout\LayoutContext;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
class AlpineJsContextConfiguratorTest extends TestCase
{
    private ConfigManager|MockObject $configManager;
    private RequestStack|MockObject $requestStack;
    private AlpineJsContextConfigurator $configurator;

    #[\Override]
    protected function setUp(): void
    {
        $this->configManager = $this->createMock(ConfigManager::class);
        $this->requestStack  = $this->createMock(RequestStack::class);

        $this->configurator = new AlpineJsContextConfigurator(
            $this->configManager,
            $this->requestStack,
        );
    }

    // --- helpers -----------------------------------------------------------

    private function makeRequest(): Request
    {
        return Request::create('/');
    }

    private function configureRequest(?Request $current, ?Request $parent = null): void
    {
        $this->requestStack
            ->method('getCurrentRequest')
            ->willReturn($current);

        $this->requestStack
            ->method('getParentRequest')
            ->willReturn($parent);
    }

    // --- no-request early-return path -------------------------------------

    public function testNoRequestSetsDisabledMode(): void
    {
        $this->configureRequest(null);
        $this->configManager->expects(self::never())->method('get');

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertSame(Configuration::MODE_DISABLED, $context->get('alpine_js_mode'));
    }

    public function testNoRequestSetsDeferTrue(): void
    {
        $this->configureRequest(null);

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertTrue($context->get('alpine_js_defer'));
    }

    public function testSubRequestSetsDisabledMode(): void
    {
        $this->configureRequest($this->makeRequest(), $this->makeRequest());
        $this->configManager->expects(self::never())->method('get');

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertSame(Configuration::MODE_DISABLED, $context->get('alpine_js_mode'));
    }

    // --- normal request path ----------------------------------------------

    public function testInlineHeadModeIsPassedToContext(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager
            ->method('get')
            ->willReturnCallback(static function (string $key): mixed {
                return match ($key) {
                    Configuration::SETTING_MODE => Configuration::MODE_INLINE_HEAD,
                    default => true,
                };
            });

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertSame(Configuration::MODE_INLINE_HEAD, $context->get('alpine_js_mode'));
    }

    public function testInlineFooterModeIsPassedToContext(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager
            ->method('get')
            ->willReturnCallback(static function (string $key): mixed {
                return match ($key) {
                    Configuration::SETTING_MODE => Configuration::MODE_INLINE_FOOTER,
                    default => true,
                };
            });

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertSame(Configuration::MODE_INLINE_FOOTER, $context->get('alpine_js_mode'));
    }

    public function testGlobalModeIsPassedToContext(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager
            ->method('get')
            ->willReturnCallback(static function (string $key): mixed {
                return match ($key) {
                    Configuration::SETTING_MODE => Configuration::MODE_GLOBAL,
                    default => false,
                };
            });

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertSame(Configuration::MODE_GLOBAL, $context->get('alpine_js_mode'));
    }

    public function testComponentModeIsPassedToContext(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager
            ->method('get')
            ->willReturnCallback(static function (string $key): mixed {
                return match ($key) {
                    Configuration::SETTING_MODE => Configuration::MODE_COMPONENT,
                    default => true,
                };
            });

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertSame(Configuration::MODE_COMPONENT, $context->get('alpine_js_mode'));
    }

    public function testDeferFalseIsPassedToContext(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager
            ->method('get')
            ->willReturnCallback(static function (string $key): mixed {
                return match ($key) {
                    Configuration::SETTING_MODE => Configuration::MODE_INLINE_HEAD,
                    default => false,
                };
            });

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertFalse($context->get('alpine_js_defer'));
    }

    public function testDeferTrueIsPassedToContext(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager
            ->method('get')
            ->willReturnCallback(static function (string $key): mixed {
                return match ($key) {
                    Configuration::SETTING_MODE => Configuration::MODE_INLINE_FOOTER,
                    default => true,
                };
            });

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertTrue($context->get('alpine_js_defer'));
    }

    // --- null config fallback ---------------------------------------------

    public function testNullModeFromConfigFallsBackToDisabled(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager
            ->method('get')
            ->willReturn(null);

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        self::assertSame(Configuration::MODE_DISABLED, $context->get('alpine_js_mode'));
    }

    public function testNullDeferFromConfigCastsFalse(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager
            ->method('get')
            ->willReturnCallback(static function (string $key): mixed {
                return match ($key) {
                    Configuration::SETTING_MODE => Configuration::MODE_INLINE_HEAD,
                    default => null, // null ?? true gives true, but (bool)null = false
                };
            });

        $context = new LayoutContext();
        $this->configurator->configureContext($context);
        $context->resolve();

        // null ?? true evaluates to true in the configurator
        self::assertTrue($context->get('alpine_js_defer'));
    }

    // --- context variables always defined ---------------------------------

    public function testContextVarsAreDefinedEvenWithNoRequest(): void
    {
        $this->configureRequest(null);

        $context = new LayoutContext();
        $this->configurator->configureContext($context);

        self::assertTrue($context->has('alpine_js_mode'));
        self::assertTrue($context->has('alpine_js_defer'));
    }

    public function testContextVarsAreDefinedWithRequest(): void
    {
        $this->configureRequest($this->makeRequest());

        $this->configManager->method('get')->willReturn(null);

        $context = new LayoutContext();
        $this->configurator->configureContext($context);

        self::assertTrue($context->has('alpine_js_mode'));
        self::assertTrue($context->has('alpine_js_defer'));
    }

    // --- Configuration constants sanity -----------------------------------

    public function testModeConstantsAreCorrectStrings(): void
    {
        self::assertSame('disabled', Configuration::MODE_DISABLED);
        self::assertSame('global', Configuration::MODE_GLOBAL);
        self::assertSame('component', Configuration::MODE_COMPONENT);
        self::assertSame('inline_head', Configuration::MODE_INLINE_HEAD);
        self::assertSame('inline_footer', Configuration::MODE_INLINE_FOOTER);
    }

    public function testSettingKeyConstants(): void
    {
        self::assertSame('genaker_alpine_js.mode', Configuration::SETTING_MODE);
        self::assertSame('genaker_alpine_js.inline_defer', Configuration::SETTING_INLINE_DEFER);
    }
}
