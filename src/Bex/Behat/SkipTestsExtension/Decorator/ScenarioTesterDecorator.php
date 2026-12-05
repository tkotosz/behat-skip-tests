<?php

declare(strict_types=1);

namespace Bex\Behat\SkipTestsExtension\Decorator;

use Behat\Behat\Tester\ScenarioTester;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\ScenarioInterface as Scenario;
use Behat\Testwork\Environment\Environment;
use Behat\Testwork\Tester\Result\TestResult;
use Behat\Testwork\Tester\Setup\Setup;
use Behat\Testwork\Tester\Setup\Teardown;
use Bex\Behat\SkipTestsExtension\ServiceContainer\Config;

class ScenarioTesterDecorator implements ScenarioTester
{
    public function __construct(
        private readonly ScenarioTester $scenarioTester,
        private readonly Config $config,
    ) {
    }

    public function setUp(Environment $env, FeatureNode $feature, Scenario $scenario, bool $skip): Setup
    {
        return $this->scenarioTester->setUp($env, $feature, $scenario, $skip);
    }

    public function test(Environment $env, FeatureNode $feature, Scenario $scenario, bool $skip): TestResult
    {
        if ($this->shouldSkipScenario($scenario)) {
            $skip = true;
        }

        return $this->scenarioTester->test($env, $feature, $scenario, $skip);
    }

    public function tearDown(Environment $env, FeatureNode $feature, Scenario $scenario, bool $skip, TestResult $result): Teardown
    {
        return $this->scenarioTester->tearDown($env, $feature, $scenario, $skip, $result);
    }

    private function shouldSkipScenario(Scenario $scenario): bool
    {
        return $this->config->shouldSkipScenarios() && $this->config->hasSkipTag($scenario->getTags());
    }
}
