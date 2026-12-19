<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Options\Option;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Contracts\RegisteredName;
use Domain\Scripts\Contracts\ScriptCommand;
use Domain\Scripts\Contracts\ScriptCondition;
use Domain\Scripts\Contracts\ScriptEnum;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Contracts\ScriptPage;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Contracts\ScriptScope;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\Exceptions\ScriptKeywordRefused;
use Illuminate\Container\Attributes\Singleton;

/**
 * Every word, comparison, trigger, scope and type of actor of the script language the enabled domains add. The triggers
 * are read once, as every command requests them.
 */
#[Singleton]
final class ScriptRegistry
{
    /**
     * @var list<RegisteredTrigger>
     */
    private array $triggers;

    public function __construct(private readonly DomainRegistry $domains) {}

    /**
     * The keyword of the words; none when no domain adds them.
     *
     * @param  string  $words
     * @return Option<ScriptKeyword>
     */
    public function keywordOf(string $words): Option
    {
        return Option::fromArraysValue($this->keywordsByWords(), $words);
    }

    /**
     * Every keyword, in the order the domains add them.
     *
     * @return list<ScriptKeyword>
     */
    public function keywords(): array
    {
        return array_values($this->keywordsByWords());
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
        return array_map(
            static fn (ScriptScope $scope): RegisteredScope => new RegisteredScope($scope),
            $this->domains->extensionsOf(ScriptScope::class),
        );
    }

    /**
     * Every command a script may run, with the group of its domain, such as Journal.Inboxes.Commands.
     *
     * @return list<RegisteredDispatch>
     */
    public function commands(): array
    {
        return array_map(
            static fn (ScriptCommand $command): RegisteredDispatch => new RegisteredDispatch($command),
            $this->domains->extensionsOf(ScriptCommand::class),
        );
    }

    /**
     * Every page a script may open, with the group of its domain: Journal, the domain's name, then Pages.
     *
     * @return list<RegisteredPage>
     */
    public function pages(): array
    {
        return array_map(
            static fn (ScriptPage $page): RegisteredPage => new RegisteredPage($page),
            $this->domains->extensionsOf(ScriptPage::class),
        );
    }

    /**
     * Every fixed set of values a script may compare with, with the group of its domain: Journal, the domain's name, then
     * Enums.
     *
     * @return list<RegisteredEnum>
     */
    public function enums(): array
    {
        return array_map(
            static fn (ScriptEnum $enum): RegisteredEnum => new RegisteredEnum($enum),
            $this->domains->extensionsOf(ScriptEnum::class),
        );
    }

    /**
     * Every type of actor a script can run for.
     *
     * @return list<ScriptRecipient>
     */
    public function recipients(): array
    {
        return $this->domains->extensionsOf(ScriptRecipient::class);
    }

    /**
     * Every comparison and predicate about one value the enabled domains add.
     *
     * @return list<ScriptCondition>
     */
    public function conditions(): array
    {
        return $this->domains->extensionsOf(ScriptCondition::class);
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

        return [...$keywords, ...$conditions, ...$registered, ...$enumValues];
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
            $names = [...$names, ...array_keys($enum->values())];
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
        $recipient = array_find(
            $this->recipients(),
            static fn (ScriptRecipient $recipient): bool => $recipient::key() === $key,
        );

        return Option::fromValue($recipient);
    }

    /**
     * Every trigger the enabled domains add, read from each domain; two with one full name are refused.
     *
     * @return list<RegisteredTrigger>
     */
    private function triggersOfDomains(): array
    {
        $triggers = array_map(
            static fn (ScriptTrigger $trigger): RegisteredTrigger => new RegisteredTrigger($trigger),
            $this->domains->extensionsOf(ScriptTrigger::class),
        );

        self::assertDistinctNames($triggers);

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

            foreach (Option::fromArraysValue($classes, $name) as $previous) {
                throw ScriptKeywordRefused::duplicateTrigger($name, $previous, $class);
            }

            $classes[$name] = $class;
        }
    }

    /**
     * The triggers, scopes, commands and pages, each a registered name.
     *
     * @return list<RegisteredName>
     */
    private function registeredNames(): array
    {
        return [...$this->triggers(), ...$this->scopes(), ...$this->commands(), ...$this->pages()];
    }

    /**
     * The keyword of each words; two with the same words are refused.
     *
     * @return array<string, ScriptKeyword>
     */
    private function keywordsByWords(): array
    {
        $keywords = [];

        foreach ($this->domains->extensionsOf(ScriptKeyword::class) as $keyword) {
            $words = $keyword::words();

            foreach (Option::fromArraysValue($keywords, $words) as $previous) {
                throw ScriptKeywordRefused::duplicateWords($words, $previous::class, $keyword::class);
            }

            $keywords[$words] = $keyword;
        }

        return $keywords;
    }
}
