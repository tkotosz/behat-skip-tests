<?php

declare(strict_types=1);

namespace Bex\Behat\SkipTestsExtension\Decorator;

use Behat\Gherkin\Node\FeatureNode;
use Behat\Testwork\Environment\Environment;
use Behat\Testwork\Tester\Result\TestResult;
use Behat\Testwork\Tester\Setup\Setup;
use Behat\Testwork\Tester\Setup\Teardown;
use Behat\Testwork\Tester\SpecificationTester;
use Bex\Behat\SkipTestsExtension\ServiceContainer\Config;

/**
 * @implements SpecificationTester<FeatureNode>
 */
class FeatureTesterDecorator implements SpecificationTester
{
    /**
     * @param SpecificationTester<FeatureNode> $featureTester
     */
    public function __construct(
        private readonly SpecificationTester $featureTester,
        private readonly Config $config,
    ) {
    }

    public function setUp(Environment $env, mixed $spec, bool $skip): Setup
    {
        return $this->featureTester->setUp($env, $spec, $skip);
    }

    public function test(Environment $env, mixed $spec, bool $skip): TestResult
    {
        if ($this->shouldSkipFeature($spec)) {
            $skip = true;
        }

        return $this->featureTester->test($env, $spec, $skip);
    }

    public function tearDown(Environment $env, mixed $spec, bool $skip, TestResult $result): Teardown
    {
        return $this->featureTester->tearDown($env, $spec, $skip, $result);
    }

    private function shouldSkipFeature(FeatureNode $feature): bool
    {
        return $this->config->shouldSkipFeatures() && $this->config->hasSkipTag($feature->getTags());
    }
}
