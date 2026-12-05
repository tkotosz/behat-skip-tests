<?php

declare(strict_types=1);

namespace Bex\Behat\SkipTestsExtension\ServiceContainer;

class Config
{
    public const CONFIG_PARAM_SKIP_SCENARIOS = 'skip_scenarios';
    public const CONFIG_PARAM_SKIP_FEATURES = 'skip_features';
    public const CONFIG_PARAM_SKIP_TAGS = 'skip_tags';

    private readonly bool $skipScenarios;

    private readonly bool $skipFeatures;

    /**
     * @var string[]
     */
    private readonly array $skipTags;

    /**
     * @param array{skip_scenarios: bool, skip_features: bool, skip_tags: string[]} $config
     */
    public function __construct(array $config)
    {
        $this->skipScenarios = $config[self::CONFIG_PARAM_SKIP_SCENARIOS];
        $this->skipFeatures = $config[self::CONFIG_PARAM_SKIP_FEATURES];
        $this->skipTags = $config[self::CONFIG_PARAM_SKIP_TAGS];
    }

    public function shouldSkipScenarios(): bool
    {
        return $this->skipScenarios;
    }

    public function shouldSkipFeatures(): bool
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
        return array_map(fn (string $tag): string => ltrim($tag, '@'), $tags);
    }
}
