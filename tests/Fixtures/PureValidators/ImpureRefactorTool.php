<?php

declare(strict_types=1);

namespace Tests\Fixtures\PureValidators;

use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A refactor tool that goes round the shared tree: it reads a file, writes one and parses on its own.
 */
final class ImpureRefactorTool extends RefactorTool
{
    protected function steps(): array
    {
        return [$this->rewrite(...)];
    }

    private function rewrite(CodebaseTree $tree): void
    {
        $code = file_get_contents('app/Note.php');
        file_put_contents('app/Note.php', (string) $code);
        new \PhpParser\ParserFactory()->createForNewestSupportedVersion()->parse((string) $code);
    }

    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase {};
    }
}
