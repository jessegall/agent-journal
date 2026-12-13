<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\Contracts\ScriptKeywordProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use App\Engine\Scripting\Exceptions\ScriptKeywordRefused;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * Every word of the script language and every trigger the enabled domains add.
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
     * Every trigger with the group of its domain, in the order the domains add them; two with one full name are refused,
     * naming both.
     *
     * @return list<RegisteredTrigger>
     */
    public function triggers(): array
    {
        $triggers = [];

        foreach ($this->domains->providing(ScriptTriggerProvider::class) as $domain) {
            $triggers = [
                ...$triggers,
                ...$this->triggersOf($domain),
            ];
        }

        self::assertDistinctNames($triggers);

        return $triggers;
    }

    /**
     * The triggers one domain adds, those of a class that does not load left out.
     *
     * @return list<RegisteredTrigger>
     */
    private function triggersOf(ScriptTriggerProvider $domain): array
    {
        $domainName = Str::beforeLast(class_basename($domain), 'Domain');
        $triggers = [];

        foreach ($domain->scriptTriggers() as $class) {
            if (! $this->domains->loads($class)) {
                continue;
            }

            $trigger = $this->container->make($class);
            $sort = RegisteredTrigger::isHookSource($trigger->source()) ? 'Hooks' : 'Events';

            $triggers[] = new RegisteredTrigger("Journal.{$domainName}.{$sort}", $trigger);
        }

        return $triggers;
    }

    /**
     * Refuses two triggers with one full name, naming both.
     *
     * @param  list<RegisteredTrigger>  $triggers
     */
    private static function assertDistinctNames(array $triggers): void
    {
        $classes = [];

        foreach ($triggers as $registered) {
            $name = $registered->name();
            $class = $registered->trigger::class;

            if (isset($classes[$name])) {
                throw ScriptKeywordRefused::duplicateTrigger($name, $classes[$name], $class);
            }

            $classes[$name] = $class;
        }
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
