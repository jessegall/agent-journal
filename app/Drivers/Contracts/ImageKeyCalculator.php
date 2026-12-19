<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

/**
 * Computes the logical keys of agent images, each a full SHA-256 of its inputs in one canonical order, so the same
 * inputs always give the same key and one changed byte gives another.
 */
interface ImageKeyCalculator
{
    /**
     * The key of an image: the SHA-256 of its type and its inputs, each array's keys sorted at every level.
     *
     * @param  string  $type  what is built, such as provider
     * @param  array<string, mixed>  $inputs  all that goes into it, such as its platform, recipes and locks
     * @return string
     */
    public function keyOf(string $type, array $inputs): string;
}
