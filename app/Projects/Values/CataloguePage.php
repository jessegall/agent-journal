<?php

declare(strict_types=1);

namespace App\Projects\Values;

/**
 * One page of the owner's projects as an agent sees them, and the id the next page starts after, if there is one.
 */
final readonly class CataloguePage
{
    /**
     * @param  list<array{id: string, label: string, access: string, current: bool, folder: string|null}>  $projects
     */
    public function __construct(public array $projects, public string|null $nextAfterId, public int $revision) {}
}
