<?php

declare(strict_types=1);

namespace Genaker\Bundle\AlpineJsBundle\DependencyInjection;

use Oro\Bundle\ConfigBundle\DependencyInjection\SettingsBuilder;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public const ROOT_NODE = 'genaker_alpine_js';

    public const MODE_DISABLED       = 'disabled';
    public const MODE_GLOBAL         = 'global';
    public const MODE_COMPONENT      = 'component';
    public const MODE_INLINE_HEAD    = 'inline_head';
    public const MODE_INLINE_FOOTER  = 'inline_footer';

    public const SETTING_MODE         = self::ROOT_NODE . '.mode';
    public const SETTING_INLINE_DEFER = self::ROOT_NODE . '.inline_defer';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ROOT_NODE);
        $rootNode    = $treeBuilder->getRootNode();

        SettingsBuilder::append($rootNode, [
            'mode'         => ['value' => self::MODE_DISABLED, 'type' => 'scalar'],
            'inline_defer' => ['value' => true, 'type' => 'boolean'],
        ]);

        return $treeBuilder;
    }
}
