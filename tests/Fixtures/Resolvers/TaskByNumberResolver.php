<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

/**
 * A lookup named as a resolver: it takes an argument and extends no resolver, so the resolver classes test names it.
 */
final class TaskByNumberResolver
{
    public function find(int $number): string
    {
        return "task {$number}";
    }
}
