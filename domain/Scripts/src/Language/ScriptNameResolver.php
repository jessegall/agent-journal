<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Scripting\RegisteredTrigger;
use Domain\Scripts\Nodes\UseNode;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Finds the trigger a written name stands for: by its full name, or by its last part when a USE names its group.
 */
final readonly class ScriptNameResolver
{
    /**
     * The start of every full name.
     */
    private const string FULL_NAME_START = 'Journal.';

    /**
     * @param  list<UseNode>  $uses
     * @param  list<RegisteredTrigger>  $triggers
     */
    public function __construct(public array $uses, private array $triggers) {}

    /**
     * The trigger the written name stands for; none when the script does not know it.
     *
     * @return Option<RegisteredTrigger>
     */
    public function triggerOf(string $name): Option
    {
        $matches = $this->matchesOf($name);
        $match = count($matches) === 1 ? $matches[0] : null;

        return Option::fromValue($match);
    }

    /**
     * Why the script does not know the written name, and what to write instead.
     */
    public function problemWith(string $name): string
    {
        $matches = $this->matchesOf($name);

        $isInTwoGroups = count($matches) > 1;

        if ($isInTwoGroups) {
            return __('scripts.language.script_name_resolver.problem_with.two_groups', ['name' => $name]);
        }

        $elsewhere = array_find($this->triggers, static fn (RegisteredTrigger $registered): bool => $registered->trigger::key() === $name);

        if ($elsewhere === null) {
            return __('scripts.language.script_name_resolver.problem_with.unknown', ['name' => $name]);
        }

        return __('scripts.language.script_name_resolver.problem_with.add_use', [
            'name' => $name,
            'group' => $elsewhere->group,
        ]);
    }

    /**
     * The USE lines that name a group no trigger stands in.
     *
     * @return list<UseNode>
     */
    public function unknownUses(): array
    {
        $groups = array_map(static fn (RegisteredTrigger $registered): string => $registered->group, $this->triggers);

        return new Collection($this->uses)
            ->reject(static fn (UseNode $use): bool => in_array($use->group, $groups, true))
            ->values()
            ->all();
    }

    /**
     * The triggers the written name may stand for: the one of that full name, or those of that last part whose group a
     * USE names.
     *
     * @return list<RegisteredTrigger>
     */
    private function matchesOf(string $name): array
    {
        $isFullName = str_starts_with($name, self::FULL_NAME_START);
        $matches = array_filter($this->triggers, fn (RegisteredTrigger $registered): bool => $this->isMatch($registered, $name, $isFullName));

        return array_values($matches);
    }

    /**
     * Whether the trigger is the one of the full name, or one of the short name whose group a USE names.
     */
    private function isMatch(RegisteredTrigger $registered, string $name, bool $isFullName): bool
    {
        if ($isFullName) {
            return $registered->name() === $name;
        }

        $groups = array_map(static fn (UseNode $use): string => $use->group, $this->uses);

        return $registered->trigger::key() === $name && in_array($registered->group, $groups, true);
    }
}
