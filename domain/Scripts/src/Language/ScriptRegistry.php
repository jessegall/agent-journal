<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\TriggerRegistry;
use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Attributes\EnumWord;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Attributes\ScriptBinding;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Contracts\DispatchableCommand;
use Domain\Scripts\Contracts\RegisteredName;
use Domain\Scripts\Contracts\ScriptCondition;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Contracts\ScriptPage;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Contracts\ScriptScope;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\Exceptions\ScriptKeywordRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * Every word, comparison, trigger, scope and type of actor of the script language the enabled domains add. The triggers
 * are made once per request: they hold the actor and command bus of the request that made them.
 */
#[Scoped]
final class ScriptRegistry
{
    /**
     * @var list<RegisteredTrigger>
     */
    private array $triggers;

    public function __construct(private readonly Journal $journal, private readonly TriggerRegistry $catalogue) {}

    /**
     * The keyword of the words; none when no domain adds them.
     *
     * @param  string  $words
     * @return Option<ScriptKeyword>
     */
    public function keywordOf(string $words): Option
    {
        return Option::fromArraysValue($this->keywordsByWords(), $words)
            ->map(static fn (JournalClass $keyword): ScriptKeyword => $keyword->make());
    }

    /**
     * Every keyword, in the order the domains add them.
     *
     * @return list<ScriptKeyword>
     */
    public function keywords(): array
    {
        $this->keywordsByWords();

        return $this->journal->extensions()->implementing(ScriptKeyword::class)->make();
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
        $scopes = $this->journal->extensions()->implementing(ScriptScope::class)->make();

        return array_map(static fn (ScriptScope $scope): RegisteredScope => new RegisteredScope($scope), $scopes);
    }

    /**
     * Every command a script may run, with the group of its domain, such as Journal.Inboxes.Commands.
     *
     * @return list<RegisteredDispatch>
     */
    public function commands(): array
    {
        $commands = $this->journal->extensions()->implementing(DispatchableCommand::class)->make();

        return array_map(
            static fn (DispatchableCommand $command): RegisteredDispatch => new RegisteredDispatch($command),
            $commands,
        );
    }

    /**
     * Every page a script may open, with the group of its domain: Journal, the domain's name, then Pages.
     *
     * @return list<RegisteredPage>
     */
    public function pages(): array
    {
        $pages = $this->journal->extensions()->implementing(ScriptPage::class)->make();

        return array_map(static fn (ScriptPage $page): RegisteredPage => new RegisteredPage($page), $pages);
    }

    /**
     * Every fixed set of values a script may compare with, with the group of its domain: Journal, the domain's name, then
     * Enums.
     *
     * @return list<RegisteredEnum>
     */
    public function enums(): array
    {
        $enums = $this->journal->extensions()->withAttribute(EnumWord::class)->all();

        return array_map(
            static fn (JournalClass $enum): RegisteredEnum => new RegisteredEnum($enum->attribute(EnumWord::class)),
            $enums,
        );
    }

    /**
     * Every type of actor a script can run for.
     *
     * @return list<ScriptRecipient>
     */
    public function recipients(): array
    {
        return $this->journal->extensions()->implementing(ScriptRecipient::class)->make();
    }

    /**
     * Every comparison and predicate about one value the enabled domains add.
     *
     * @return list<ScriptCondition>
     */
    public function conditions(): array
    {
        return $this->journal->extensions()->implementing(ScriptCondition::class)->make();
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
        $conditions = $this->journal->extensions()->implementing($type)->groupedBy(Condition::class, 'phrase');

        return Option::fromArraysValue($conditions, $words)
            ->flatMap(static fn (ClassSelection $sharing): Option => $sharing->first())
            ->map(static fn (JournalClass $condition): ScriptCondition => $condition->make());
    }

    /**
     * Every word and full name a script can use: the keywords, the comparisons and predicates, and the full names of the
     * triggers, scopes, commands and pages.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $keywords = array_keys($this->keywordsByWords());

        $conditions = $this->journal
            ->extensions()
            ->implementing(ScriptCondition::class)
            ->groupedBy(Condition::class, 'phrase');

        $registered = array_map(static fn (RegisteredName $name): string => $name->name(), $this->registeredNames());
        $enumValues = $this->enumValueNames();

        return [...$keywords, ...array_keys($conditions), ...$registered, ...$enumValues];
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
            static fn (RegisteredTrigger $found): bool => $found->source === $source,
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
        $recipients = $this->journal
            ->extensions()
            ->implementing(ScriptRecipient::class)
            ->groupedBy(ActorKey::class, 'key');

        return Option::fromArraysValue($recipients, $key)
            ->flatMap(static fn (ClassSelection $sharing): Option => $sharing->first())
            ->map(static fn (JournalClass $recipient): ScriptRecipient => $recipient->make());
    }

    /**
     * Every trigger the enabled domains add, read from each domain; two with one full name are refused.
     *
     * @return list<RegisteredTrigger>
     */
    private function triggersOfDomains(): array
    {
        $found = $this->journal->extensions()->implementing(ScriptTrigger::class)->make();

        $triggers = array_map($this->registered(...), $found);

        self::assertDistinctNames($triggers);

        return $triggers;
    }

    /**
     * The word with what it waits for: the trigger of the engine it is bound to, or else what it names itself, as one of
     * an installed extension may.
     */
    private function registered(ScriptTrigger $trigger): RegisteredTrigger
    {
        $reflector = Reflector::of($trigger);

        if (! $reflector->hasAttribute(ScriptBinding::class)) {
            $declared = TriggeredBy::of($trigger);

            return new RegisteredTrigger($trigger, $declared->source, $declared->recipients);
        }

        $binding = $reflector->attribute(ScriptBinding::class);

        return new RegisteredTrigger($trigger, $this->catalogue->definitionOf($binding->key)->source, $binding->recipients);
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
     * @return array<string, JournalClass<ScriptKeyword>>
     */
    private function keywordsByWords(): array
    {
        return $this->journal->extensions()->implementing(ScriptKeyword::class)
            ->keyedBy(Keyword::class, 'words', ScriptKeywordRefused::duplicateWords(...));
    }
}
