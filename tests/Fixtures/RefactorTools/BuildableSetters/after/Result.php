<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BuildableSetters;

/**
 * What a planner plans from.
 */
final class Result
{
    /**
     * @var list<string>
     */
    public array $stated = [];

    public array $bare = [];
}
