<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * One section of refactoring that several tools share, such as dropping unused imports: it changes the shared tree in
 * location, and never reads, parses or writes a file itself.
 */
interface RefactorStep
{
    public function __invoke(CodebaseTree $tree): void;
}
