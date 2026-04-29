<?php

declare(strict_types=1);

namespace Genaker\Bundle\AlpineJsBundle\Layout\Extension;

use Genaker\Bundle\AlpineJsBundle\DependencyInjection\Configuration;
use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Component\Layout\ContextInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Injects the Alpine.js activation mode into the layout context so
 * layout.yml blocks can conditionally render the init element.
 */
class AlpineJsContextConfigurator
{
    public function __construct(
        private readonly ConfigManager $configManager,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function configureContext(ContextInterface $context): void
    {
        $context->getResolver()->setDefined('alpine_js_mode');
        $context->getResolver()->setDefined('alpine_js_defer');

        $request = $this->requestStack->getCurrentRequest();

        if ($request === null || $this->requestStack->getParentRequest() !== null) {
            $context->set('alpine_js_mode', Configuration::MODE_DISABLED);
            $context->set('alpine_js_defer', true);

            return;
        }

        $mode = (string) ($this->configManager->get(Configuration::SETTING_MODE) ?? Configuration::MODE_DISABLED);
        $defer = (bool) ($this->configManager->get(Configuration::SETTING_INLINE_DEFER) ?? true);

        $context->set('alpine_js_mode', $mode);
        $context->set('alpine_js_defer', $defer);
    }
}
