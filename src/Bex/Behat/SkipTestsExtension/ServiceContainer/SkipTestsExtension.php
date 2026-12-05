<?php

namespace Bex\Behat\SkipTestsExtension\ServiceContainer;

use Behat\Testwork\ServiceContainer\Extension;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use Bex\Behat\SkipTestsExtension\Decorator\FeatureTesterDecorator;
use Bex\Behat\SkipTestsExtension\Decorator\ScenarioTesterDecorator;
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
    const CONFIG_KEY = 'skiptests';

    const CONFIG_ID = 'bex.skip_tests_extension.config';

    /**
     * {@inheritdoc}
     */
    public function getConfigKey(): string
    {
        return self::CONFIG_KEY;
    }

    /**
     * {@inheritdoc}
     */
    public function process(ContainerBuilder $container): void
    {
        // nothing to do here
    }

    /**
     * {@inheritdoc}
     */
    public function initialize(ExtensionManager $extensionManager): void
    {
        // nothing to do here
    }

    /**
     * {@inheritdoc}
     */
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

    /**
     * {@inheritdoc}
     */
    public function load(ContainerBuilder $container, array $config): void
    {
        $container->set(self::CONFIG_ID, new Config($config));

        // Behat's own service ids of its scenario, scenario outline example and feature testers
        $this->decorate($container, 'tester.scenario', 'bex.tester.scenario.decorator', ScenarioTesterDecorator::class);
        $this->decorate($container, 'tester.example', 'bex.tester.example.decorator', ScenarioTesterDecorator::class);
        $this->decorate($container, 'tester.specification', 'bex.tester.feature.decorator', FeatureTesterDecorator::class);
    }

    /**
     * Wraps one of Behat's testers into the given decorator, which marks tagged tests as skipped
     *
     * @param string $testerId
     * @param string $decoratorId
     * @param string $decoratorClass
     */
    private function decorate(ContainerBuilder $container, $testerId, $decoratorId, $decoratorClass): void
    {
        $decorator = new Definition($decoratorClass, [
            new Reference($decoratorId . '.inner'),
            new Reference(self::CONFIG_ID),
        ]);
        $decorator->setDecoratedService($testerId);
        $container->setDefinition($decoratorId, $decorator);
    }

    /**
     * @return \Closure
     */
    private function getSkipTagsInitializer()
    {
        return function ($value) {
            $value = empty($value) ? ['pending', 'skip'] : $value;
            return is_array($value) ? $value : [$value];
        };
    }
}
