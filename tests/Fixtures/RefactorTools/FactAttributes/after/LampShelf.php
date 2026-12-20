<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

/**
 * A shelf of lamp parts.
 */
interface LampShelf
{
    /**
     * @return array<string, class-string>
     */
    public function bulbs(): array;

    /**
     * @return list<class-string>
     */
    public function shades(): array;

    /**
     * @return list<class-string>
     */
    public function sockets(): array;
}
