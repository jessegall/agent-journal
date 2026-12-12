<?php

declare(strict_types=1);

namespace Tests\Fixtures\GeneratedCode;

use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Tools\CodeGenerator;

/**
 * Writes the spine traits.
 */
final class SpineApiWriter extends CodeGenerator
{
    public static function key(): string
    {
        return 'spine-api';
    }

    protected function steps(): array
    {
        return [
            $this->writeGenerated(...),
        ];
    }

    /**
     * Gives no file.
     */
    protected function generate(CodebaseTree $tree): array
    {
        return [];
    }

    /**
     * No tests of its own.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase {};
    }
}
