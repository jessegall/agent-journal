<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Http\Pages\PageObject;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Resource;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;
use Throwable;

/**
 * @implements FileScan<string>
 */
final class PageClassRoleScan implements FileScan
{
    /** @var list<class-string> */
    private const array PAGE_CLASSES = [PageObject::class, Resolver::class, Data::class, Resource::class, Throwable::class];

    public function key(): string
    {
        return 'page-class-role';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $findings = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name !== null && ! array_any(self::PAGE_CLASSES, fn (string $base) => Reflector::matchesType($name, $base))) {
                $findings[] = $class->getStartLine()."\tMove {$name} beside the code it supports.";
            }
        }

        return $findings;
    }
}
