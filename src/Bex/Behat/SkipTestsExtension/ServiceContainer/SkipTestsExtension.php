<?php

declare(strict_types=1);

namespace Bex\Behat\SkipTestsExtension\ServiceContainer;

use Behat\Testwork\ServiceContainer\Extension;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use Bex\Behat\SkipTestsExtension\Decorator\FeatureTesterDecorator;
use Bex\Behat\SkipTestsExtension\Decorator\ScenarioTesterDecorator;
use Closure;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * This class is the entry point of the extension
 *
 * @license http://opensource.org/licenses/MIT The MIT License
 */
class SkipTestsExtension implements Extension
{
    public const CONFIG_KEY = 'skiptests';

    public const CONFIG_ID = 'bex.skip_tests_extension.config';

    public function getConfigKey(): string
    {
        return self::CONFIG_KEY;
    }

    public function process(ContainerBuilder $container): void
    {
        // nothing to do here
    }

    public function initialize(ExtensionManager $extensionManager): void
    {
        // nothing to do here
    }

    public function configure(ArrayNodeDefinition $builder): void
    {
        $builder
            ->children()
                ->booleanNode(Config::CONFIG_PARAM_SKIP_SCENARIOS)
                    ->defaultTrue()
                ->end()
                ->booleanNode(Config::CONFIG_PARAM_SKIP_FEATURES)
                    ->defaultTrue()
                ->end()
                ->arrayNode(Config::CONFIG_PARAM_SKIP_TAGS)
                    ->defaultValue(['pending', 'skip'])
                    ->beforeNormalization()
                        ->always($this->getSkipTagsInitializer())
                    ->end()
                    ->prototype('scalar')->end()
                ->end()
            ->end();
    }

    public function load(ContainerBuilder $container, array $config): void
    {
        // Behat has already validated the configuration against the tree in configure(), which gives it this shape
        /** @var array{skip_scenarios: bool, skip_features: bool, skip_tags: string[]} $config */
        $container->set(self::CONFIG_ID, new Config($config));

        // Behat's own service ids of its scenario, scenario outline example and feature testers
        $this->decorate($container, 'tester.scenario', 'bex.tester.scenario.decorator', ScenarioTesterDecorator::class);
        $this->decorate($container, 'tester.example', 'bex.tester.example.decorator', ScenarioTesterDecorator::class);
        $this->decorate($container, 'tester.specification', 'bex.tester.feature.decorator', FeatureTesterDecorator::class);
    }

    /**
     * Wraps one of Behat's testers into the given decorator, which marks tagged tests as skipped
     */
    private function decorate(ContainerBuilder $container, string $testerId, string $decoratorId, string $decoratorClass): void
    {
        $decorator = new Definition($decoratorClass, [
            new Reference($decoratorId . '.inner'),
            new Reference(self::CONFIG_ID),
        ]);
        $decorator->setDecoratedService($testerId);
        $container->setDefinition($decoratorId, $decorator);
    }

    /**
     * Accepts the skip tags as a single tag or a list, and falls back to the defaults when empty
     *
     * Tags are strings, like Behat's own tag filter: a number such as 123 means the tag @123. Values that are not
     * scalars are left for the configuration tree to reject
     */
    private function getSkipTagsInitializer(): Closure
    {
        return function (mixed $value): array {
            $value = empty($value) ? ['pending', 'skip'] : $value;
            $tags = is_array($value) ? $value : [$value];

            return array_map(fn (mixed $tag): mixed => is_scalar($tag) ? (string) $tag : $tag, $tags);
        };
    }
}
