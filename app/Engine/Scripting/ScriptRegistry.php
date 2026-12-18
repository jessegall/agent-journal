<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\RegisteredName;
use App\Engine\Scripting\Contracts\ScriptCommandProvider;
use App\Engine\Scripting\Contracts\ScriptComparisonProvider;
use App\Engine\Scripting\Contracts\ScriptCondition;
use App\Engine\Scripting\Contracts\ScriptEnumProvider;
use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\Contracts\ScriptKeywordProvider;
use App\Engine\Scripting\Contracts\ScriptPageProvider;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\Contracts\ScriptRecipientProvider;
use App\Engine\Scripting\Contracts\ScriptScopeProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use App\Engine\Scripting\Exceptions\ScriptKeywordRefused;
use App\Engine\States\Enums\HookType;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Str;

/**
 * Every word, comparison, trigger, scope and type of actor of the script language the enabled domains add. The triggers
 * are read once, as every command requests them.
 */
final class ScriptRegistry
{
    /**
     * @var list<RegisteredTrigger>|null
     */
    private array|null $triggers = null;

    public function __construct(private readonly DomainRegistry $domains, private readonly Container $container) {}

    /**
     * The keyword of the words; none when no domain adds them.
     *
     * @param  string  $words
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
        return $this->triggers ??= $this->triggersOfDomains();
    }

    /**
     * Every scope with the group of its domain, such as Journal.Actors.Scope.
     *
     * @return list<RegisteredScope>
     */
    public function scopes(): array
    {
        $scopes = [];

        foreach ($this->domains->providing(ScriptScopeProvider::class) as $domain) {
            $group = 'Journal.'.self::nameOf($domain).'.Scope';

            foreach ($this->loadedOf($domain->scriptScopes()) as $scope) {
                $scopes[] = new RegisteredScope($group, $scope);
            }
        }

        return $scopes;
    }

    /**
     * Every command a script may run, with the group of its domain, such as Journal.Inboxes.Commands.
     *
     * @return list<RegisteredDispatch>
     */
    public function commands(): array
    {
        $commands = [];

        foreach ($this->domains->providing(ScriptCommandProvider::class) as $domain) {
            $group = 'Journal.'.self::nameOf($domain).'.Commands';

            foreach ($this->loadedOf($domain->scriptCommands()) as $command) {
                $commands[] = new RegisteredDispatch($group, $command);
            }
        }

        return $commands;
    }

    /**
     * Every page a script may open, with the group of its domain: Journal, the domain's name, then Pages.
     *
     * @return list<RegisteredPage>
     */
    public function pages(): array
    {
        $pages = [];

        foreach ($this->domains->providing(ScriptPageProvider::class) as $domain) {
            $group = 'Journal.'.self::nameOf($domain).'.Pages';

            foreach ($this->loadedOf($domain->scriptPages()) as $page) {
                $pages[] = new RegisteredPage($group, $page);
            }
        }

        return $pages;
    }

    /**
     * Every fixed set of values a script may compare with, with the group of its domain: Journal, the domain's name, then
     * Enums.
     *
     * @return list<RegisteredEnum>
     */
    public function enums(): array
    {
        $enums = [];

        foreach ($this->domains->providing(ScriptEnumProvider::class) as $domain) {
            $group = 'Journal.'.self::nameOf($domain).'.Enums';

            foreach ($this->loadedOf($domain->scriptEnums()) as $enum) {
                $enums[] = new RegisteredEnum($group, $enum);
            }
        }

        return $enums;
    }

    /**
     * Every type of actor a script can run for.
     *
     * @return list<ScriptRecipient>
     */
    public function recipients(): array
    {
        $classes = $this->domains->classesOf(ScriptRecipientProvider::class, static fn (ScriptRecipientProvider $domain): array => $domain->scriptRecipients());

        return array_map(fn (string $class): ScriptRecipient => $this->container->make($class), $classes);
    }

    /**
     * Every comparison and predicate about one value the enabled domains add.
     *
     * @return list<ScriptCondition>
     */
    public function conditions(): array
    {
        $classes = $this->domains->classesOf(ScriptComparisonProvider::class, static fn (ScriptComparisonProvider $domain): array => $domain->scriptComparisons());

        return array_map(fn (string $class): ScriptCondition => $this->container->make($class), $classes);
    }

    /**
     * The registered condition of the type whose words are these, such as the comparison STARTS WITH; none when no
     * domain that is on gives it.
     *
     * @template TCondition of ScriptCondition
     *
     * @param  string  $words
     * @param  class-string<TCondition>  $type
     * @return Option<TCondition>
     */
    public function conditionOf(string $words, string $type): Option
    {
        $ofType = array_filter(
            $this->conditions(),
            static fn (ScriptCondition $found): bool => $found instanceof $type,
        );

        $condition = array_find($ofType, static fn (ScriptCondition $found): bool => implode(' ', $found::words()) === $words);

        return Option::fromValue($condition);
    }

    /**
     * Every word and full name a script can use: the keywords, the comparisons and predicates, and the full names of the
     * triggers, scopes, commands and pages.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $keywords = array_map(static fn (ScriptKeyword $keyword): string => $keyword::words(), $this->keywords());
        $conditions = array_map(static fn (ScriptCondition $condition): string => implode(' ', $condition::words()), $this->conditions());
        $registered = array_map(static fn (RegisteredName $name): string => $name->name(), $this->registeredNames());
        $enumValues = $this->enumValueNames();

        return [
            ...$keywords,
            ...$conditions,
            ...$registered,
            ...$enumValues,
        ];
    }

    /**
     * The full name of every value of every fixed set.
     *
     * @return list<string>
     */
    private function enumValueNames(): array
    {
        $names = [];

        foreach ($this->enums() as $enum) {
            $names = [
                ...$names,
                ...array_keys($enum->values()),
            ];
        }

        return $names;
    }

    /**
     * The triggers that wait for the source: a type of hook, or the class of an event or a command.
     *
     * @param  string|HookType  $source
     * @return list<RegisteredTrigger>
     */
    public function triggersFor(string|HookType $source): array
    {
        $triggers = array_filter(
            $this->triggers(),
            static fn (RegisteredTrigger $found): bool => $found->trigger->source() === $source,
        );

        return array_values($triggers);
    }

    /**
     * The scope of the full name, such as Journal.Actors.Scope.Agent; none when no domain that is on adds it.
     *
     * @param  string  $name
     * @return Option<RegisteredScope>
     */
    public function scopeNamed(string $name): Option
    {
        $scope = array_find($this->scopes(), static fn (RegisteredScope $found): bool => $found->name() === $name);

        return Option::fromValue($scope);
    }

    /**
     * The type of actor of the key; none when no domain adds it.
     *
     * @param  string  $key
     * @return Option<ScriptRecipient>
     */
    public function recipientOf(string $key): Option
    {
        $recipient = array_find($this->recipients(), static fn (ScriptRecipient $found): bool => $found::key() === $key);

        return Option::fromValue($recipient);
    }

    /**
     * The objects of the classes that load, made by the container.
     *
     * @template T of object
     *
     * @param  list<class-string<T>>  $classes
     * @return list<T>
     */
    private function loadedOf(array $classes): array
    {
        $loaded = array_filter($classes, $this->domains->loads(...));

        $made = array_map(fn (string $class): object => $this->container->make($class), $loaded);

        /**
         * @var list<T> $objects
         */
        $objects = array_values($made);

        return $objects;
    }

    /**
     * The name a domain gives the groups of its names: its class without Domain, such as Inboxes.
     */
    private static function nameOf(object $domain): string
    {
        return Str::beforeLast(class_basename($domain), 'Domain');
    }

    /**
     * Every trigger the enabled domains add, read from each domain; two with one full name are refused.
     *
     * @return list<RegisteredTrigger>
     */
    private function triggersOfDomains(): array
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
     * @param  ScriptTriggerProvider  $domain
     * @return list<RegisteredTrigger>
     */
    private function triggersOf(ScriptTriggerProvider $domain): array
    {
        $domainName = self::nameOf($domain);
        $triggers = [];

        foreach ($this->loadedOf($domain->scriptTriggers()) as $trigger) {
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

    /**
     * The triggers, scopes, commands and pages, each a registered name.
     *
     * @return list<RegisteredName>
     */
    private function registeredNames(): array
    {
        return [
            ...$this->triggers(),
            ...$this->scopes(),
            ...$this->commands(),
            ...$this->pages(),
        ];
    }
}
