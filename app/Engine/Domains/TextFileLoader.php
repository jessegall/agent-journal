<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Translation\FileLoader;
use Override;

/**
 * Loads the language files, each with the texts for agents from the prompts file beside it, whose keys start with prompts.
 */
final class TextFileLoader extends FileLoader
{
    /**
     * The name of the language file that holds prompts, and of their part of a key.
     */
    private const string PROMPTS = 'prompts';

    /**
     * {@inheritDoc}
     *
     * @param  array<string>  $paths
     * @param  string  $locale
     * @param  string  $group
     * @return array<string, string>
     */
    #[Override]
    protected function loadPaths(array $paths, $locale, $group): array
    {
        $texts = [];

        foreach ($paths as $path) {
            $groupTexts = parent::loadPaths([$path], $locale, $group);

            if ($groupTexts === []) {
                continue;
            }

            $texts = array_replace_recursive($texts, $groupTexts);

            foreach (parent::loadPaths([$path], $locale, self::PROMPTS) as $key => $text) {
                $texts[self::PROMPTS.".{$key}"] = $text;
            }
        }

        return $texts;
    }
}
