<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;

/**
 * The pages, the rows of records and the groups in the side navigation, in the order they show: those of one domain, or
 * those of all. Every change gives a new navigation. A key that names nothing is passed over, as the domain it is of may
 * be off, and what no key names keeps its place.
 */
final readonly class Navigation
{
    /**
     * @param  list<NavigationEntry>  $entries
     */
    private function __construct(public array $entries) {}

    /**
     * A domain with no page in the side navigation.
     */
    public static function none(): self
    {
        return new self([]);
    }

    /**
     * A domain's pages and groups in the side navigation.
     */
    public static function of(NavigationEntry ...$entries): self
    {
        return new self(array_values($entries));
    }

    /**
     * The icon of the first entry; none for a domain without one.
     *
     * @return Option<Icon|ExtensionIcon>
     */
    public function icon(): Option
    {
        return Option::fromValue(array_first($this->entries))->flatMap(
            static fn (NavigationEntry $entry): Option => $entry->leadingIcon(),
        );
    }

    /**
     * The icon of the first entry when it is one of the journal's own.
     *
     * @return Option<Icon>
     */
    public function journalIcon(): Option
    {
        return $this->icon()->flatMap(self::asOwnIcon(...));
    }

    /**
     * The same entries with those of the keys at the front, in the order of the keys. One that stood in a group leaves it.
     */
    public function startingWith(string ...$keys): self
    {
        $ordered = array_values($keys);
        $first = self::pickedFrom([...$this->membersByKey(), ...$this->entriesByKey()], $ordered);

        return new self([...$first, ...$this->entriesWithout($ordered)]);
    }

    /**
     * The same entries with those of the keys together at the end under one row, which folds them away, in the order of the
     * keys. Nothing changes when none of them is there.
     *
     * @param  string  $key  what names the group, begun with the name of the domain that makes it
     * @param  string  $label
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  ...$memberKeys
     * @return self
     */
    public function withGroup(string $key, string $label, Icon|ExtensionIcon $icon, string ...$memberKeys): self
    {
        return $this->gathering(array_values($memberKeys), $key, $label, new Some($icon));
    }

    /**
     * The same entries with those of the keys together at the end under a heading, which shows them until a user folds it,
     * in the order of the keys. Nothing changes when none of them is there.
     *
     * @param  string  $key  what names the group, begun with the name of the domain that makes it
     * @param  string  $label
     * @param  string  ...$memberKeys
     * @return self
     */
    public function withHeading(string $key, string $label, string ...$memberKeys): self
    {
        return $this->gathering(array_values($memberKeys), $key, $label);
    }

    /**
     * The same entries with those of the keys out of the sidebar, also when they stand in a group. A page keeps its
     * address, so a link to it still opens it.
     */
    public function hiding(string ...$keys): self
    {
        $hidden = array_values($keys);

        return new self(
            array_map(static fn (NavigationEntry $entry): NavigationEntry => $entry->hiding($hidden), $this->entries),
        );
    }

    /**
     * The same entries with the pages and rows of the keys in a new group at the end.
     *
     * @param  list<string>  $memberKeys
     * @param  string  $key
     * @param  string  $label
     * @param  Option<Icon|ExtensionIcon>  $icon
     * @return self
     */
    private function gathering(
        array $memberKeys,
        string $key,
        string $label,
        Option $icon = new None(),
    ): self {
        $members = self::pickedFrom($this->membersByKey(), $memberKeys);

        if ($members === []) {
            return $this;
        }

        $group = new NavigationGroup($key, $label, $members, $icon);

        return new self([...$this->entriesWithout($memberKeys), $group]);
    }

    /**
     * What is left of the entries without those the keys name, in their order.
     *
     * @param  list<string>  $keys
     * @return list<NavigationEntry>
     */
    private function entriesWithout(array $keys): array
    {
        $left = [];

        foreach ($this->entries as $entry) {
            array_push($left, ...$entry->without($keys));
        }

        return $left;
    }

    /**
     * The entries by what names them.
     *
     * @return array<string, NavigationEntry>
     */
    private function entriesByKey(): array
    {
        $entries = [];

        foreach ($this->entries as $entry) {
            $entries[$entry->key()] = $entry;
        }

        return $entries;
    }

    /**
     * The pages and rows by what names them, also those in a group.
     *
     * @return array<string, NavigationItem|NavigationRows>
     */
    private function membersByKey(): array
    {
        $members = [];

        foreach ($this->entries as $entry) {
            foreach ($entry->members() as $member) {
                $members[$member->key()] = $member;
            }
        }

        return $members;
    }

    /**
     * Those of the entries the keys name, in the order of the keys.
     *
     * @template TEntry of NavigationEntry
     *
     * @param  array<string, TEntry>  $entries  by what names them
     * @param  list<string>  $keys
     * @return list<TEntry>
     */
    private static function pickedFrom(array $entries, array $keys): array
    {
        $picked = [];

        foreach (array_unique($keys) as $key) {
            array_push($picked, ...Option::fromArraysValue($entries, $key));
        }

        return $picked;
    }

    /**
     * The icon when it is one of the journal.
     *
     * @param  Icon|ExtensionIcon  $icon
     * @return Option<Icon>
     */
    private static function asOwnIcon(Icon|ExtensionIcon $icon): Option
    {
        if (! $icon instanceof Icon) {
            return new None();
        }

        return new Some($icon);
    }
}
