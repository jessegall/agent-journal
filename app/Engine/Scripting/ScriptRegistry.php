<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\Contracts\ScriptKeywordProvider;
use App\Engine\Scripting\Exceptions\ScriptKeywordRefused;
use Illuminate\Contracts\Container\Container;
use PhpOption\Option;

/**
 * Every word of the script language the enabled domains add, by its words.
 */
final readonly class ScriptRegistry
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The keyword of the words; none when no domain adds them.
     *
     * @return Option<ScriptKeyword>
     */
    public function keywordOf(string $words): Option
    {
        $classes = $this->classesByWords();

        return Option::fromValue($classes[$words] ?? null)->map(fn (string $class): ScriptKeyword => $this->container->make($class));
    }

    /**
     * Every keyword, in the order the domains add them.
     *
     * @return list<ScriptKeyword>
     */
    public function keywords(): array
    {
        $classes = array_values($this->classesByWords());

        return array_map(fn (string $class): ScriptKeyword => $this->container->make($class), $classes);
    }

    /**
     * The class of every keyword by its words; two classes with the same words are refused, naming both.
     *
     * @return array<string, class-string<ScriptKeyword>>
     */
    private function classesByWords(): array
    {
        $provided = $this->domains->classesOf(ScriptKeywordProvider::class, static fn (ScriptKeywordProvider $domain): array => $domain->scriptKeywords());
        $classes = [];

        foreach ($provided as $class) {
            $words = $class::words();

            if (isset($classes[$words])) {
                throw ScriptKeywordRefused::duplicateWords($words, $classes[$words], $class);
            }

            $classes[$words] = $class;
        }

        return $classes;
    }
}
