<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The class constants of a file whose value is only another class's constant, each with its line and name.
 *
 * @implements FileScan<array{line: int, name: string}>
 */
final readonly class ForwardingConstantScan implements FileScan
{
    public function key(): string
    {
        return 'forwarding-constant-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, ClassConst::class) as $declaration) {
            foreach ($declaration->consts as $constant) {
                if ($this->isForwarding($constant->value)) {
                    $found[] = ['line' => $declaration->getStartLine(), 'name' => $constant->name->toString()];
                }
            }
        }

        return $found;
    }

    /**
     * Whether a value is a bare constant of another class, such as ChatPage::COMPONENT.
     */
    private function isForwarding(mixed $value): bool
    {
        if (! $value instanceof ClassConstFetch || ! $value->class instanceof Name || ! $value->name instanceof Identifier) {
            return false;
        }

        $isSelfReference = in_array($value->class->toLowerString(), ['self', 'static', 'parent'], true);

        return ! $isSelfReference && $value->name->toString() !== 'class';
    }
}
