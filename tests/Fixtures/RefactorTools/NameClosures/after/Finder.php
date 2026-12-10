<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NameClosures;

use Closure;

/**
 * A class with a loop given a closure as one side of a condition.
 */
final class Finder
{
    /**
     * @param  list<string>  $names
     */
    public function hasReadyName(bool $isReady, array $names): bool
    {
        return $isReady && $this->hasMatchingName($names);
    }

    /**
     * @param  list<string>  $items
     */
    private function any(array $items, Closure $test): bool
    {
        foreach ($items as $item) {
            if ($test($item)) {
                return true;
            }
        }

        return false;
    }
    private function hasMatchingName(array $names): bool
    {
        return $this->any($names, static fn (string $name): bool => $name === 'x');
    }
}
