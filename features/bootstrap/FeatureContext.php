<?php

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Runs Behat with this extension on a small test project and checks its output.
 *
 * Each scenario gets a fresh project in a temporary folder: the steps write its feature, context and
 * configuration (behat.php), then run this repository's Behat on it.
 */
class FeatureContext implements Context
{
    /** @var Filesystem */
    private $filesystem;

    /** @var string */
    private $workingDirectory;

    /** @var Process|null */
    private $behatProcess;

    public function __construct()
    {
        $this->filesystem = new Filesystem();
    }

    #[BeforeScenario]
    public function createWorkingDirectory()
    {
        $this->workingDirectory = sys_get_temp_dir() . '/behat-skip-tests-test-' . bin2hex(random_bytes(6));
        $this->filesystem->mkdir($this->workingDirectory . '/features/bootstrap');
        $this->behatProcess = null;
    }

    #[AfterScenario]
    public function removeWorkingDirectory()
    {
        $this->filesystem->remove($this->workingDirectory);
    }

    #[Given('I have the configuration:')]
    public function iHaveTheConfiguration(PyStringNode $config)
    {
        $this->filesystem->dumpFile($this->workingDirectory . '/behat.php', $config->getRaw());
    }

    #[Given('I have the feature:')]
    public function iHaveTheFeature(PyStringNode $content)
    {
        $this->filesystem->dumpFile($this->workingDirectory . '/features/feature.feature', $content->getRaw());
    }

    #[Given('I have the context:')]
    public function iHaveTheContext(PyStringNode $definition)
    {
        $this->filesystem->dumpFile(
            $this->workingDirectory . '/features/bootstrap/FeatureContext.php',
            $definition->getRaw()
        );
    }

    #[When('I run Behat')]
    public function iRunBehat()
    {
        $this->runBehat([]);
    }

    #[When('I run Behat with :parameters parameter')]
    public function iRunBehatWithParameter($parameters)
    {
        $this->runBehat(explode(' ', $parameters));
    }

    #[Then('it should pass with :message')]
    public function itShouldPassWith($message)
    {
        if ($this->behatProcess->getExitCode() !== 0) {
            throw new RuntimeException(sprintf(
                "Behat was expected to pass, but it failed with exit code %d.\nOutput:\n%s",
                $this->behatProcess->getExitCode(),
                $this->getOutput()
            ));
        }

        $this->iShouldSeeTheMessage($message);
    }

    #[Then('it should fail with :message')]
    public function itShouldFailWith($message)
    {
        if ($this->behatProcess->getExitCode() === 0) {
            throw new RuntimeException(sprintf(
                "Behat was expected to fail, but it passed.\nOutput:\n%s",
                $this->getOutput()
            ));
        }

        $this->iShouldSeeTheMessage($message);
    }

    #[Then('I should see the message :message')]
    public function iShouldSeeTheMessage($message)
    {
        $output = $this->getOutput();

        if (mb_strpos($output, $message) === false) {
            throw new RuntimeException(sprintf(
                "Behat output did not contain the message \"%s\".\nOutput:\n%s",
                $message,
                $output
            ));
        }
    }

    /**
     * @param string[] $parameters
     */
    private function runBehat(array $parameters)
    {
        $behat = dirname(__DIR__, 2) . '/bin/behat';

        $this->behatProcess = new Process(array_merge([PHP_BINARY, $behat], $parameters), $this->workingDirectory);
        $this->behatProcess->run();
    }

    /**
     * @return string
     */
    private function getOutput()
    {
        return $this->behatProcess->getOutput() . $this->behatProcess->getErrorOutput();
    }
}
