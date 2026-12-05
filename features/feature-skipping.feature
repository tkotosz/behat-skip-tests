Feature: Skip features
  In order to skip not-yet-implemented feature
  As a developer
  I should be able to force behat to skip all scenario within a feature

  Background:
    Given I have the feature:
      """
      @pending
      Feature: First feature

      Scenario: My scenario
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

  Scenario: Skip pending feature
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
    Then I should see the message "1 scenario (1 undefined)"

  Scenario: Not skipping feature non-pending features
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

      Scenario: My scenario
        Given I have a passing step
        When I have a failing step
        Then I have a totally new undefined step
      """
    When I run Behat with "--no-snippets" parameter
    Then I should see the message "1 scenario (1 failed)"

  Scenario: Not skipping pending features
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(SkipTestsExtension::class, [
              'skip_features' => false,
          ]))
      );
      """
    When I run Behat with "--no-snippets" parameter
    Then I should see the message "1 scenario (1 failed)"
