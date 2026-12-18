<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\RegisteredName;
use App\Engine\Scripting\RegisteredDispatch;
use App\Engine\Scripting\RegisteredEnum;
use App\Engine\Scripting\RegisteredPage;
use App\Engine\Scripting\RegisteredScope;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\Scripting\ScriptNode;
use App\Engine\Scripting\ScriptRegistry;
use Domain\Scripts\Nodes\UseNode;
use Illuminate\Support\Collection;

/**
 * Finds the trigger, scope or command a written name stands for: by its full name, or by its last part when a USE names its
 * group.
 */
final readonly class ScriptNameResolver
{
    /**
     * The start of every full name.
     */
    private const string FULL_NAME_START = 'Journal.';

    /**
     * @var list<UseNode>
     */
    public array $uses;

    /**
     * @param  list<ScriptNode>  $lines
     * @param  list<RegisteredTrigger>  $triggers
     * @param  list<RegisteredScope>  $scopes
     * @param  list<RegisteredDispatch>  $commands
     * @param  list<RegisteredPage>  $pages
     * @param  list<RegisteredEnum>  $enums
     */
    public function __construct(
        array $lines,
        private array $triggers,
        private array $scopes,
        private array $commands,
        private array $pages,
        private array $enums = [],
    ) {
        $uses = array_filter($lines, static fn (ScriptNode $line): bool => $line instanceof UseNode);

        $this->uses = array_values($uses);
    }

    /**
     * The names a compiled script runs with: every registered one, each by its full name, as no USE line is kept.
     */
    public static function ofRegistry(ScriptRegistry $registry): self
    {
        return new self(
            [],
            $registry->triggers(),
            $registry->scopes(),
            $registry->commands(),
            $registry->pages(),
            $registry->enums(),
        );
    }

    /**
     * The trigger the written name stands for; none when the script does not name one.
     *
     * @param  string  $name
     * @return Option<RegisteredTrigger>
     */
    public function triggerOf(string $name): Option
    {
        return $this->onlyMatchOf($name, $this->triggers);
    }

    /**
     * The scope the written name stands for; none when the script does not name one.
     *
     * @param  string  $name
     * @return Option<RegisteredScope>
     */
    public function scopeOf(string $name): Option
    {
        return $this->onlyMatchOf($name, $this->scopes);
    }

    /**
     * The command the written name stands for; none when the script does not name one.
     *
     * @param  string  $name
     * @return Option<RegisteredDispatch>
     */
    public function commandOf(string $name): Option
    {
        return $this->onlyMatchOf($name, $this->commands);
    }

    /**
     * The page the written name stands for; none when the script does not name one.
     *
     * @param  string  $name
     * @return Option<RegisteredPage>
     */
    public function pageOf(string $name): Option
    {
        return $this->onlyMatchOf($name, $this->pages);
    }

    /**
     * The full name of the command or the page the written name stands for; any other word as it is written.
     */
    public function fullNameOf(string $name): string
    {
        $registered = $this->commandOf($name)->orElse($this->pageOf($name));

        return $registered->map(static fn (RegisteredName $found): string => $found->name())->getOrElse($name);
    }

    /**
     * The value a full name written as a value stands for: a scope's name, such as Journal.Actors.Scope.Agent, is the text
     * actor.type holds, and the name of a value of a fixed set, such as Journal.Tasks.Enums.Status.Open, is that value;
     * none for a name the journal does not have.
     *
     * @param  string  $name
     * @return Option<int|string>
     */
    public function valueOfName(string $name): Option
    {
        $enumValues = $this->enumValues();

        if (array_key_exists($name, $enumValues)) {
            return new Some($enumValues[$name]);
        }

        $scope = array_find($this->scopes, static fn (RegisteredScope $found): bool => $found->name() === $name);

        return Option::fromValue($scope)->map(static fn (RegisteredScope $found): string => $found->name());
    }

    /**
     * The value of every case of every fixed set, by its full name.
     *
     * @return array<string, int|string>
     */
    private function enumValues(): array
    {
        $values = [];

        foreach ($this->enums as $enum) {
            $values = [
                ...$values,
                ...$enum->values(),
            ];
        }

        return $values;
    }

    /**
     * Why no page stands for the written name, and what to write instead.
     */
    public function pageProblemWith(string $name): string
    {
        return $this->problemWith($name, $this->pages, 'scripts.language.script_name_resolver.problem_with.unknown_page');
    }

    /**
     * Why no command stands for the written name, and what to write instead.
     */
    public function commandProblemWith(string $name): string
    {
        return $this->problemWith($name, $this->commands, 'scripts.language.script_name_resolver.problem_with.unknown_command');
    }

    /**
     * Why no trigger stands for the written name, and what to write instead.
     */
    public function triggerProblemWith(string $name): string
    {
        return $this->problemWith($name, $this->triggers, 'scripts.language.script_name_resolver.problem_with.unknown');
    }

    /**
     * Why no scope stands for the written name, and what to write instead.
     */
    public function scopeProblemWith(string $name): string
    {
        return $this->problemWith($name, $this->scopes, 'scripts.language.script_name_resolver.problem_with.unknown_scope');
    }

    /**
     * The USE lines that name a group nothing stands in.
     *
     * @return list<UseNode>
     */
    public function unknownUses(): array
    {
        $registered = [
            ...$this->triggers,
            ...$this->scopes,
            ...$this->commands,
            ...$this->pages,
        ];

        $groups = array_map(static fn (RegisteredName $found): string => $found->group(), $registered);

        return new Collection($this->uses)
            ->reject(static fn (UseNode $use): bool => in_array($use->group, $groups, true))
            ->values()
            ->all();
    }

    /**
     * The one name of the list the written name stands for; none for no match or two.
     *
     * @template T of RegisteredName
     *
     * @param  string  $name
     * @param  list<T>  $registered
     * @return Option<T>
     */
    private function onlyMatchOf(string $name, array $registered): Option
    {
        $matches = $this->matchesOf($name, $registered);
        $match = count($matches) === 1 ? $matches[0] : null;

        return Option::fromValue($match);
    }

    /**
     * The group a USE must name for the trigger's last part to stand for a registered trigger; none when no USE would.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function triggerGroupOf(string $name): Option
    {
        $isInTwoGroups = count($this->matchesOf($name, $this->triggers)) > 1;
        $elsewhere = array_find($this->triggers, static fn (RegisteredName $found): bool => $found->key() === $name);

        return Option::fromValue($elsewhere)
            ->filterNot(static fn (): bool => $isInTwoGroups)
            ->map(static fn (RegisteredName $found): string => $found->group());
    }

    /**
     * Why none of the list stands for the written name: two groups share it, a USE is missing, or nothing has it.
     *
     * @param  string  $name
     * @param  list<RegisteredName>  $registered
     * @param  string  $unknownKey
     * @return string
     */
    private function problemWith(string $name, array $registered, string $unknownKey): string
    {
        $isInTwoGroups = count($this->matchesOf($name, $registered)) > 1;

        if ($isInTwoGroups) {
            return __('scripts.language.script_name_resolver.problem_with.two_groups', ['name' => $name]);
        }

        $elsewhere = array_find($registered, static fn (RegisteredName $found): bool => $found->key() === $name);

        if ($elsewhere === null) {
            return __($unknownKey, ['name' => $name]);
        }

        return __('scripts.language.script_name_resolver.problem_with.add_use', [
            'name' => $name,
            'group' => $elsewhere->group(),
        ]);
    }

    /**
     * The names of the list the written name may stand for: the one of that full name, or those of that last part whose
     * group a USE names.
     *
     * @template T of RegisteredName
     *
     * @param  string  $name
     * @param  list<T>  $registered
     * @return list<T>
     */
    private function matchesOf(string $name, array $registered): array
    {
        $isFullName = str_starts_with($name, self::FULL_NAME_START);
        $matches = array_filter($registered, fn (RegisteredName $found): bool => $this->isMatch($found, $name, $isFullName));

        return array_values($matches);
    }

    /**
     * Whether the registered name is the one of the full name, or one of the last part whose group a USE names.
     */
    private function isMatch(RegisteredName $found, string $name, bool $isFullName): bool
    {
        if ($isFullName) {
            return $found->name() === $name;
        }

        $groups = array_map(static fn (UseNode $use): string => $use->group, $this->uses);

        return $found->key() === $name && in_array($found->group(), $groups, true);
    }
}
