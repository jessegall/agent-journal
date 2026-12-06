<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Resolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use PhpParser\Node\Attribute;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<array{line: int, fault: string}>
 */
final class RequestScopeScan implements FileScan
{
    public function key(): string
    {
        return 'request-scope-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $findings = [];

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->isAbstract() || $class->extends === null || $class->namespacedName === null) {
                continue;
            }

            $name = $class->namespacedName->toString();

            if (! Reflector::extendsType($name, FormRequest::class) && ! Reflector::extendsType($name, Resolver::class)) {
                continue;
            }

            $attributes = $finder->findInstanceOf($class->attrGroups, Attribute::class);

            if (array_any($attributes, self::isAttributeMark(...))) {
                continue;
            }

            if (! array_any($attributes, fn (Attribute $attribute) => $attribute->name->toString() === Scoped::class)) {
                $findings[] = ['line' => $class->getStartLine(), 'fault' => "Add #[Scoped] to {$name}."];
            }
        }

        return $findings;
    }

    /**
     * Whether the mark is PHP's #[Attribute]: an attribute class is built by PHP from its declaration, never by the
     * container, so a scope means nothing to it.
     */
    private static function isAttributeMark(Attribute $attribute): bool
    {
        return $attribute->name->toString() === \Attribute::class;
    }
}
