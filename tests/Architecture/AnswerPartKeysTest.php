<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\AnswerPartTexts;
use Tests\Architecture\Support\DomainFiles;
use Tests\Support\RegisteredAgentTexts;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A context or message line given a string is given the key of a registered agent text, never words of its own, so
 * every word an agent reads comes from the texts.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class AnswerPartKeysTest extends TestCase
{
    private const string HOW_TO_FIX = "Give each of these answer lines the key of a registered agent text:\n";

    private const string FIXTURES = 'tests/Fixtures/AnswerParts';

    public function test_every_answer_line_given_a_string_names_a_registered_text(): void
    {
        $this->assertNoResults($this->strayIn([app_path(), ...DomainFiles::domainCode()]), self::HOW_TO_FIX);
    }

    public function test_an_unknown_key_and_words_put_together_are_found(): void
    {
        $fixture = self::FIXTURES.'/StrayLines.php';

        $this->assertSame(["{$fixture}:26", "{$fixture}:27"], $this->strayIn([base_path(self::FIXTURES)]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function strayIn(array $folders): array
    {
        $keys = RegisteredAgentTexts::in($this->app);
        $stray = [];

        foreach (ScanCache::findingsInFolders(new AnswerPartTexts(), $folders) as $path => $texts) {
            foreach ($texts as $text) {
                if ($text['key'] === null || ! array_key_exists($text['key'], $keys)) {
                    $stray[] = substr($path, strlen(base_path()) + 1).':'.$text['line'];
                }
            }
        }

        return $stray;
    }
}
