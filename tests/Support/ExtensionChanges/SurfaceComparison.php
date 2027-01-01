<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

/**
 * What differs between two versions in what an extension can use.
 */
final class SurfaceComparison
{
    /**
     * @var array<string, Declaration>
     */
    private array $before = [];

    /**
     * @var array<string, Declaration>
     */
    private array $after = [];

    /**
     * The new name of each moved or renamed class, by its old name.
     *
     * @var array<string, string>
     */
    private array $moves = [];

    private readonly TypeCoverage $types;

    public function __construct(private readonly Surface $old, private readonly Surface $new)
    {
        $this->before = $old->offered($new);
        $this->after = $new->offered($old);
        $this->moves = $this->movesBetween();
        $this->types = new TypeCoverage($new);
    }

    /**
     * @return list<Change>
     */
    public function changes(): array
    {
        $changes = [];

        foreach ($this->before as $name => $declaration) {
            $now = $this->moves[$name] ?? $name;

            if (! isset($this->after[$now])) {
                $changes[] = new Change($name, "{$declaration->type} {$declaration->shortName()}", '', true);

                continue;
            }

            if ($now !== $name) {
                $changes[] = new Change($name, $name, $now, true);
            }

            array_push($changes, ...$this->declarationChanges($declaration, $this->after[$now]));
        }

        $moved = array_flip($this->moves);

        foreach ($this->after as $name => $declaration) {
            if (! isset($this->before[$name]) && ! isset($moved[$name])) {
                $changes[] = new Change($name, '', "{$declaration->type} {$declaration->shortName()}", false);
            }
        }

        $changes = $this->withoutRepeats($changes);

        usort($changes, static fn (Change $one, Change $other): int => [$one->door, $one->before] <=> [$other->door, $other->before]);

        return $changes;
    }

    /**
     * The new contributions that have reload signals and implement extension contracts.
     *
     * @return list<string>
     */
    public function newContributions(): array
    {
        $lines = [];
        $offered = $this->new->offered($this->old);

        foreach (array_diff_key($this->new->declarations, $this->old->declarations) as $declaration) {
            if ($declaration->type !== 'class' || $declaration->reloadSignals === []) {
                continue;
            }

            $contracts = array_intersect($this->new->supertypesOf($declaration), $this->new->extensionContracts);

            foreach ($contracts as $contract) {
                if (! isset($offered[$contract])) {
                    continue;
                }

                $events = implode('`, `', $declaration->reloadSignals);
                $lines[] = "- `{$contract}`: `{$declaration->name}` reloads on `{$events}`.";
            }
        }

        sort($lines);

        return $lines;
    }

    /**
     * A removed class is moved when one new class has its short name, and renamed when one has exactly its members.
     *
     * @return array<string, string>
     */
    private function movesBetween(): array
    {
        $gone = array_diff_key($this->before, $this->after);
        $new = array_diff_key($this->after, $this->before);
        $moves = $this->paired($gone, $new, static fn (Declaration $one): string => "{$one->type} {$one->shortName()}");

        $gone = array_diff_key($gone, $moves);
        $new = array_diff_key($new, array_flip($moves));

        return $moves + $this->paired($gone, $new, static function (Declaration $one): string {
            $signatures = array_map(static fn (Member $member): string => $member->full, $one->members);

            sort($signatures);

            return count($signatures) < 2 ? '' : $one->type.implode("\n", $signatures);
        });
    }

    /**
     * The gone and new declarations that alone share a mark.
     *
     * @param  array<string, Declaration>  $gone
     * @param  array<string, Declaration>  $new
     * @param  \Closure(Declaration): string  $mark  empty for a declaration that pairs with none
     * @return array<string, string>
     */
    private function paired(array $gone, array $new, \Closure $mark): array
    {
        $byMark = [];

        foreach (['gone' => $gone, 'new' => $new] as $side => $declarations) {
            foreach ($declarations as $name => $declaration) {
                $byMark[$mark($declaration)][$side][] = $name;
            }
        }

        $pairs = [];

        foreach ($byMark as $key => $sides) {
            if ($key !== '' && count($sides['gone'] ?? []) === 1 && count($sides['new'] ?? []) === 1) {
                $pairs[$sides['gone'][0]] = $sides['new'][0];
            }
        }

        return $pairs;
    }

    /**
     * @return list<Change>
     */
    private function declarationChanges(Declaration $before, Declaration $after): array
    {
        $changes = [];
        $name = $after->name;

        if ($after->isFinal && ! $before->isFinal) {
            $changes[] = new Change($name, "class {$before->shortName()}", "final class {$after->shortName()}", true);
        }

        $lost = array_intersect(
            array_diff(
                $this->moved($this->old->supertypesOf($this->old->declarations[$before->name])),
                $this->new->supertypesOf($this->new->declarations[$name]),
            ),
            $this->moved(array_keys($this->before)),
        );

        if ($lost !== []) {
            $short = array_map(static fn (string $type): string => basename(str_replace('\\', '/', $type)), $lost);
            $changes[] = new Change($name, 'is a '.implode(', ', $short), 'no longer is one', true);
        }

        $gone = array_diff_key($before->members, $after->members);
        $new = array_diff_key($after->members, $before->members);
        $renamed = $this->renamedMembers($gone, $new);

        foreach ($before->members as $key => $member) {
            $now = $after->members[$renamed[$key] ?? $key] ?? null;

            if ($now === null) {
                $changes[] = new Change($this->doorOf($name, $member), $member->short, '', true);

                continue;
            }

            if ($this->movedText($member->full) !== $now->full && ! $this->breaksNobody($member, $now, $after)) {
                $isSameShort = $member->short === $now->short;
                $isOption = $this->onlyTakesMore($member, $now, $after) && ! ($now->isDemanded && $this->new->isFilledElsewhere($after));
                $changes[] = new Change(
                    $this->doorOf($name, $member),
                    $isSameShort ? $member->full : $member->short,
                    $isSameShort ? $now->full : $now->short,
                    ! $isOption,
                    $isOption,
                );
            }
        }

        foreach (array_diff_key($new, array_flip($renamed)) as $member) {
            $isDemanded = $member->isDemanded && $this->new->isFilledElsewhere($after);

            $changes[] = new Change($this->doorOf($name, $member), '', $member->short, $isDemanded);
        }

        return $changes;
    }

    /**
     * Whether everything an extension did with the member as it was still works, so the change needs no line.
     */
    private function breaksNobody(Member $before, Member $after, Declaration $owner): bool
    {
        if ($before->union !== []) {
            return $this->propTakesMore($before, $after);
        }

        if ($this->isWrittenAgain($after, $owner) || $this->movedText($before->words) !== $after->words) {
            return false;
        }

        if ($before->isMethod) {
            return count($before->parameters) === count($after->parameters)
                && $this->types->covers($this->movedText($before->type), $after->type)
                && $this->takesEveryCall($before, $after)
                && $this->keepsDefaults($before, $after);
        }

        return $before->isReadonly && $this->types->covers($this->movedText($before->type), $after->type);
    }

    /**
     * Whether another domain or package writes the member itself, so its types have to stay as they are.
     */
    private function isWrittenAgain(Member $member, Declaration $owner): bool
    {
        $isFree = $member->name === '__construct' || $owner->isFinal;

        return ($member->isDemanded || ! $isFree) && $this->new->isFilledElsewhere($owner);
    }

    /**
     * Whether every call of the method as it was still works: its parameters stand first and each new one has a default.
     */
    private function onlyTakesMore(Member $before, Member $after, Declaration $owner): bool
    {
        if (! $before->isMethod || $this->movedText($before->words) !== $after->words) {
            return false;
        }

        $isSameResult = $this->movedText($before->type) === $after->type;

        if (! $isSameResult && ($this->isWrittenAgain($after, $owner) || ! $this->types->covers($this->movedText($before->type), $after->type))) {
            return false;
        }

        return $this->takesEveryCall($before, $after);
    }

    private function takesEveryCall(Member $before, Member $after): bool
    {
        foreach ($after->parameters as $at => $parameter) {
            $old = $before->parameters[$at] ?? null;
            $isNeeded = $parameter['default'] === '';

            if ($old === null) {
                if ($isNeeded) {
                    return false;
                }

                continue;
            }

            $type = $this->movedText($old['type']);
            $isTaken = str_starts_with($parameter['name'], '&')
                ? $type === $parameter['type']
                : $this->types->covers($parameter['type'], $type);

            if ($old['name'] !== $parameter['name'] || ! $isTaken || ($isNeeded && $old['default'] !== '')) {
                return false;
            }
        }

        return count($after->parameters) >= count($before->parameters);
    }

    private function keepsDefaults(Member $before, Member $after): bool
    {
        return array_all(
            $before->parameters,
            fn (array $old, int $at): bool => $old['default'] === ''
                || $this->movedText($old['default']) === $after->parameters[$at]['default'],
        );
    }

    /**
     * Whether a component takes every value of the prop it took, and may still be left out where it could be.
     */
    private function propTakesMore(Member $before, Member $after): bool
    {
        if (($after->isDemanded && ! $before->isDemanded) || ($before->isOptional && ! $after->isOptional)) {
            return false;
        }

        // Vue reads an attribute that is absent or empty otherwise once a prop takes a boolean.
        if (array_intersect(array_diff($after->union, $before->union), ['boolean', 'true', 'false']) !== []) {
            return false;
        }

        return array_all($before->union, static fn (string $type): bool => self::isAmong($type, $after->union));
    }

    /**
     * @param  list<string>  $union
     */
    private static function isAmong(string $type, array $union): bool
    {
        if (array_intersect($union, [$type, 'any', 'unknown']) !== []) {
            return true;
        }

        $isText = str_starts_with($type, '"') || str_starts_with($type, "'") || str_starts_with($type, '`');

        return ($isText && in_array('string', $union, true)) || (is_numeric($type) && in_array('number', $union, true));
    }

    /**
     * A removed member is renamed when one new member differs from it in its name alone.
     *
     * @param  array<string, Member>  $gone
     * @param  array<string, Member>  $new
     * @return array<string, string>
     */
    private function renamedMembers(array $gone, array $new): array
    {
        $shapes = [];

        foreach (['gone' => $gone, 'new' => $new] as $side => $members) {
            foreach ($members as $key => $member) {
                $full = $side === 'gone' ? $this->movedText($member->full) : $member->full;
                $shape = implode('', explode($member->name, $full, 2));

                if (str_contains($full, '(') && ! str_contains($full, '()')) {
                    $shapes[$shape][$side][] = $key;
                }
            }
        }

        $renamed = [];

        foreach ($shapes as $sides) {
            if (count($sides['gone'] ?? []) === 1 && count($sides['new'] ?? []) === 1) {
                $renamed[$sides['gone'][0]] = $sides['new'][0];
            }
        }

        return $renamed;
    }

    /**
     * Drops a change of an inherited member that the class it comes from reports itself.
     *
     * @param  list<Change>  $changes
     * @return list<Change>
     */
    private function withoutRepeats(array $changes): array
    {
        $reported = [];

        foreach ($changes as $change) {
            $reported[$change->door][] = [$change->before, $change->after];
        }

        return array_values(array_filter($changes, function (Change $change) use ($reported): bool {
            [$name, $member] = array_pad(explode('::', $change->door, 2), 2, '');

            if ($member === '') {
                return true;
            }

            $declaration = $this->new->declarations[$name] ?? $this->old->declarations[$name] ?? null;

            if ($declaration === null) {
                return true;
            }

            $surface = isset($this->new->declarations[$name]) ? $this->new : $this->old;

            return ! array_any(
                $surface->supertypesOf($declaration),
                static fn (string $type): bool => in_array([$change->before, $change->after], $reported["{$type}::{$member}"] ?? [], true),
            );
        }));
    }

    private function doorOf(string $name, Member $member): string
    {
        return "{$name}::{$member->name}";
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function moved(array $names): array
    {
        return array_map(fn (string $name): string => $this->moves[$name] ?? $name, $names);
    }

    private function movedText(string $text): string
    {
        return strtr($text, $this->moves);
    }
}
