<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Inertia\Support\Header;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines on which a test names an Inertia request header by hand, as a string or through Inertia's Header class.
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class InertiaHeaderScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'inertia-header-1';
    }

    public function collect(ParsedFile $file): array
    {
        $names = NodeIndex::find($file->statements, self::namesInertiaHeader(...));
        $lines = array_unique(array_map(fn (Node $name) => $name->getStartLine(), $names));
        sort($lines);

        return $lines;
    }

    private static function namesInertiaHeader(Node $node): bool
    {
        return match (true) {
            $node instanceof String_ => str_starts_with(strtolower($node->value), strtolower(Header::INERTIA)),
            $node instanceof ClassConstFetch => $node->class instanceof Name
                && $node->class->toString() === Header::class,
            default => false,
        };
    }
}
