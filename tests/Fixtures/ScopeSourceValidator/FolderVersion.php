<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeSourceValidator;

/**
 * The revision of a folder a move expects.
 */
final readonly class FolderVersion
{
    public function __construct(public int $revision) {}
}
