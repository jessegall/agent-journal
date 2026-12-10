<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineIfConditions;

final class Gate
{
    public function folds(string $path): string
    {
        if (is_link($path)) {
            return 'link';
        }

        return 'file';
    }

    public function foldsNegated(string $path): string
    {
        if (!is_dir($path)) {
            return 'file';
        }

        return 'folder';
    }

    public function keepsReusedVariable(string $path): string
    {
        $isReused = is_file($path);

        if ($isReused) {
            return $isReused ? 'file' : 'none';
        }

        return 'none';
    }

    public function keepsJoinedCondition(string $path): string
    {
        $isJoined = is_file($path) && is_readable($path);

        if ($isJoined) {
            return 'file';
        }

        return 'none';
    }
}
