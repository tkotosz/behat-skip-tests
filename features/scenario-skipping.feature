Feature: Skip scenarios
  In order to skip not-yet-implemented scenarios
  As a developer
  I should be able to force behat to skip specific scenarios

  Background:
    Given I have the feature:
      """
      Feature: First feature

      Scenario: First scenario
        Given I have a passing step
        When I have another passing step
        Then I have another passing step

      @pending
      Scenario: Second scenario
        Given I have a passing step
        When I have a failing step
        Then I have a totally new undefined step
      """
    And I have the context:
      """
      <?php
      use Behat\Behat\Context\Context;
      use Behat\Step\Given;
      class FeatureContext implements Context
      {
          #[Given('I have a passing step')]
          public function iHaveAPassingStep()
          {
              return true;
          }

          #[Given('I have another passing step')]
          public function iHaveAnotherPassingStep()
          {
              return true;
          }

          #[Given('I have a failing step')]
          public function iHaveAFailingStep()
          {
              throw new \Exception('error');
          }
      }
      """

  Scenario: Skip pending scenario
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class))
      );
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "2 scenarios (1 passed, 1 undefined)"

  Scenario: Skipped scenario without undefined steps is reported as skipped
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class))
      );
      """
    And I have the feature:
      """
      Feature: First feature

      Scenario: First scenario
        Given I have a passing step

      @skip
      Scenario: Second scenario
        Given I have a passing step
        When I have a failing step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "2 scenarios (1 passed, 1 skipped)"
    And I should see the message "3 steps (1 passed, 2 skipped)"

  Scenario: Skip pending scenario in the legacy Gherkin mode
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\GherkinOptions;
      use Behat\Config\Profile;
      use Behat\Gherkin\GherkinCompatibilityMode;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))
              ->withGherkinOptions((new GherkinOptions())->withCompatibilityMode(GherkinCompatibilityMode::LEGACY))
              ->withExtension(new Extension(SkipTestsExtension::class))
      );
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "2 scenarios (1 passed, 1 undefined)"

  Scenario: Not skipping pending scenario
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class, [
              'skip_scenarios' => false,
          ]))
      );
      """
    When I run Behat with "--no-snippets" parameter
    Then it should fail with "2 scenarios (1 passed, 1 failed)"

  Scenario: Skipping scenario based on custom skip-tags
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class, [
              'skip_tags' => ['mytag', 'myothertag'],
          ]))
      );
      """
    And I have the feature:
      """
      Feature: First feature

      Scenario: First scenario
        Given I have a passing step
        When I have another passing step
        Then I have another passing step

      @mytag
      Scenario: Second scenario
        Given I have a passing step
        When I have a not yet implemented but defined step
        Then I have a totally new undefined step

      @myothertag
      Scenario: Third scenario
        Given I have a passing step
        When I have a not yet implemented but defined step
        Then I have a totally new undefined step

      Scenario: Forth scenario
        Given I have a passing step
        When I have another passing step
        Then I have another passing step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "4 scenarios (2 passed, 2 undefined)"

  Scenario: Background skipped for skipped scenario
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class))
      );
      """
    And I have the feature:
      """
      Feature: Multi-step feature

      Background:
        Given I have a failing step

      @pending
      Scenario: my scenario
        Given I have a passing step
        When I have a failing step
        Then I have a totally new undefined step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "1 scenario (1 undefined)"

  Scenario: Skip pending examples (scenario outline)
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class))
      );
      """
    And I have the feature:
      """
      Feature: Multi-step feature

      @pending
      Scenario Outline: my outline scenario
        Given I have a <first> step
        When I have a <second> step
        Then I should have a <third> step

        Examples:
          | first   | second  | third   |
          | passing | failing | skipped |
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "1 scenario (1 undefined)"

  Scenario: Skip only the examples table with a skip tag
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class))
      );
      """
    And I have the feature:
      """
      Feature: Multi-step feature

      Scenario Outline: my outline scenario
        Given I have a <first> step

        Examples:
          | first   |
          | passing |

        @pending
        Examples:
          | first   |
          | failing |
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "2 scenarios (1 passed, 1 skipped)"

  Scenario: Custom skip-tags replace the default ones
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class, [
              'skip_tags' => ['mytag'],
          ]))
      );
      """
    And I have the feature:
      """
      Feature: First feature

      @mytag
      Scenario: First scenario
        Given I have a failing step

      @pending
      Scenario: Second scenario
        Given I have a failing step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should fail with "2 scenarios (1 failed, 1 skipped)"

  Scenario: Skip-tags given as a single tag
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class, [
              'skip_tags' => 'mytag',
          ]))
      );
      """
    And I have the feature:
      """
      Feature: First feature

      Scenario: First scenario
        Given I have a passing step

      @mytag
      Scenario: Second scenario
        Given I have a passing step
        When I have a failing step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "2 scenarios (1 passed, 1 skipped)"

  Scenario: Empty skip-tags fall back to the default ones
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class, [
              'skip_tags' => [],
          ]))
      );
      """
    And I have the feature:
      """
      Feature: First feature

      Scenario: First scenario
        Given I have a passing step

      @pending
      Scenario: Second scenario
        Given I have a passing step
        When I have a failing step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "2 scenarios (1 passed, 1 skipped)"

  Scenario: Skip-tags given with the "@" prefix
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class, [
              'skip_tags' => ['@mytag'],
          ]))
      );
      """
    And I have the feature:
      """
      Feature: First feature

      Scenario: First scenario
        Given I have a passing step

      @mytag
      Scenario: Second scenario
        Given I have a passing step
        When I have a failing step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "2 scenarios (1 passed, 1 skipped)"

  Scenario: Numeric skip-tags
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class, [
              'skip_tags' => [123],
          ]))
      );
      """
    And I have the feature:
      """
      Feature: First feature

      Scenario: First scenario
        Given I have a passing step

      @123
      Scenario: Second scenario
        Given I have a passing step
        When I have a failing step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "2 scenarios (1 passed, 1 skipped)"

  Scenario: Skip all scenarios of a rule
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class))
      );
      """
    And I have the feature:
      """
      Feature: First feature

      @pending
      Rule: First rule

        Scenario: First scenario
          Given I have a failing step

        Scenario: Second scenario
          Given I have a failing step

      Rule: Second rule

        Scenario: Third scenario
          Given I have a passing step
      """
    When I run Behat with "--no-snippets" parameter
    Then it should pass with "3 scenarios (1 passed, 2 skipped)"
