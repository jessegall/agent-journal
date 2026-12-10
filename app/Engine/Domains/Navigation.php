<?php

declare(strict_types=1);

namespace App\Engine\Domains;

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
}
