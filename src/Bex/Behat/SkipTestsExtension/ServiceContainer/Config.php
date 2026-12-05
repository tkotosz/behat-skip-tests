<?php

namespace Bex\Behat\SkipTestsExtension\ServiceContainer;

class Config
{
    const CONFIG_PARAM_SKIP_SCENARIOS = 'skip_scenarios';
    const CONFIG_PARAM_SKIP_FEATURES = 'skip_features';
    const CONFIG_PARAM_SKIP_TAGS = 'skip_tags';

    /**
     * @var bool
     */
    private $skipScenarios;

    /**
     * @var bool
     */
    private $skipFeatures;

    /**
     * @var string[]
     */
    private $skipTags = [];

    /**
     * @param array $config
     */
    public function __construct($config)
    {
        $this->skipScenarios = $config[self::CONFIG_PARAM_SKIP_SCENARIOS];
        $this->skipFeatures = $config[self::CONFIG_PARAM_SKIP_FEATURES];
        $this->skipTags = $config[self::CONFIG_PARAM_SKIP_TAGS];
    }

    /**
     * @return bool
     */
    public function shouldSkipScenarios()
    {
        return $this->skipScenarios;
    }

    /**
     * @return bool
     */
    public function shouldSkipFeatures()
    {
        return $this->skipFeatures;
    }

    /**
     * Tells whether the given tags of a feature or scenario include a skip tag
     *
     * Tags are compared without their "@" prefix: Behat returns tags with it in its default Gherkin mode,
     * and without it in the legacy mode
     *
     * @param string[] $tags
     */
    public function hasSkipTag(array $tags): bool
    {
        $matchingSkipTags = array_intersect($this->withoutPrefix($tags), $this->withoutPrefix($this->skipTags));

        return !empty($matchingSkipTags);
    }

    /**
     * @param string[] $tags
     *
     * @return string[]
     */
    private function withoutPrefix(array $tags): array
    {
        return array_map(function ($tag) {
            return ltrim($tag, '@');
        }, $tags);
    }
}
