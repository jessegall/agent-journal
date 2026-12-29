<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Override;

/**
 * A group in the side navigation. One with an icon is a row, such as More, that folds what it holds away; one without is a
 * heading, whose pages and rows show until a user folds it.
 */
final readonly class NavigationGroup implements NavigationEntry
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  list<NavigationItem|NavigationRows>  $members
     * @param  Option<Icon|ExtensionIcon>  $icon
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $members,
        public Option $icon = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->key;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leadingIcon(): Option
    {
        return $this->icon;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function members(): array
    {
        return $this->members;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function without(array $keys): Option
    {
        $left = [];

        foreach ($this->members as $member) {
            array_push($left, ...$member->without($keys));
        }

        if ($left === [] || in_array($this->key, $keys, true)) {
            return new None();
        }

        return new Some(clone ($this, ['members' => $left]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hiding(array $keys): self
    {
        $members = array_map(
            static fn (NavigationItem|NavigationRows $member): NavigationItem|NavigationRows => $member->hiding($keys),
            $this->members,
        );

        return clone ($this, ['members' => $members]);
    }
}
