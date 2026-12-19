<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use App\Enums\Icon;

/**
 * The pages and groups of pages a domain puts in the side navigation, in the order they show.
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
     * The icon of the first page; none for a domain without one.
     *
     * @return Option<Icon>
     */
    public function icon(): Option
    {
        return Option::fromValue(array_first($this->entries))->flatMap(self::iconOf(...));
    }

    /**
     * The icon of the entry's first page.
     *
     * @param  NavigationEntry  $entry
     * @return Option<Icon>
     */
    private static function iconOf(NavigationEntry $entry): Option
    {
        return $entry->leadingIcon();
    }
}
