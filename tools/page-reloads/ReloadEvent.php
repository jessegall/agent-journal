<?php

declare(strict_types=1);

namespace Tools\PageReloads;

/**
 * An event group that reloads a piece of a page: only when it happens in the record the page is about, or wherever it
 * happens.
 */
final readonly class ReloadEvent
{
    public function __construct(public string $name, public bool $isPlaced) {}
}
