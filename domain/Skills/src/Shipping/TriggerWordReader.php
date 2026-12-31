<?php

declare(strict_types=1);

namespace Domain\Skills\Shipping;

use Domain\Skills\Exceptions\ShippedSkillUnfit;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;

/**
 * Reads the words a key of a language file holds in every language that has it, all together.
 */
final readonly class TriggerWordReader
{
    public function __construct(private Translator $translator, private Filesystem $files) {}

    /**
     * The words of every language, each once and in order; refused when no language has any.
     *
     * @param  string  $key  such as core.skill_words.transcripts
     * @return list<string>
     */
    public function read(string $key): array
    {
        $words = array_merge(...array_map($this->wordsIn($key, ?), $this->languages()));

        if ($words === []) {
            throw ShippedSkillUnfit::noWords($key);
        }

        $unique = array_unique($words);

        sort($unique);

        return $unique;
    }

    /**
     * The words the key holds in the language; none when it has not the key.
     *
     * @param  string  $key
     * @param  string  $language
     * @return list<string>
     */
    private function wordsIn(string $key, string $language): array
    {
        $found = $this->translator->get($key, [], $language, fallback: false);

        if ($found === $key) {
            return [];
        }

        $isWordList = is_array($found) && array_is_list($found)
            && array_all($found, static fn (mixed $word): bool => is_string($word) && filled($word));

        if (! $isWordList) {
            throw ShippedSkillUnfit::wordsOf($key, $language);
        }

        return $found;
    }

    /**
     * The languages there are language files for.
     *
     * @return list<string>
     */
    private function languages(): array
    {
        $loader = $this->translator->getLoader();
        $folders = $loader instanceof FileLoader ? $loader->paths() : [];
        $languages = array_map($this->languagesUnder(...), array_filter($folders, $this->files->isDirectory(...)));

        return array_values(array_unique(array_merge([], ...$languages)));
    }

    /**
     * The languages with a folder under the folder of language files.
     *
     * @param  string  $folder
     * @return list<string>
     */
    private function languagesUnder(string $folder): array
    {
        return array_values(array_map(basename(...), $this->files->directories($folder)));
    }
}
