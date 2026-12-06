<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeSourceValidator;

/**
 * An entry value shaped like a command: the project it moves a folder in and the version it expects.
 */
final readonly class FolderMove
{
    public function __construct(public string $projectId, public FolderVersion $version) {}
}
