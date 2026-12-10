<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Entries;

use App\Support\Reflection\Reflector;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Deprecated\Support\Reflection\ClassConstant;
use Tests\Deprecated\Support\ScanCache\FileScan;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\ScanCache\ScanCache;

/** @implements FileScan<array{class: string, constant: string}> */
final class PageConstantScan implements FileScan
{
    /**
     * @param  class-string  $class
     * @return list<string>
     */
    public static function pagesOf(string $class): array
    {
        $controller = Reflector::of($class);
        $pages = [];

        foreach ($controller->lineage() as $declaringType) {
            foreach ([$declaringType, ...$declaringType->allTraits(), ...$declaringType->interfaces()] as $source) {
                foreach (self::namesOf($source) as $name) {
                    $page = ClassConstant::valueOf($class, $name);

                    if (is_string($page)) {
                        $pages[$page] = true;
                    }
                }
            }
        }

        return array_keys($pages);
    }

    public function key(): string
    {
        return 'page-constants-2';
    }

    public function collect(ParsedFile $file): array
    {
        $declarations = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, ClassLike::class) as $type) {
            if ($type->namespacedName === null) {
                continue;
            }

            foreach ($type->getConstants() as $declaration) {
                foreach ($declaration->consts as $constant) {
                    $name = $constant->name->toString();

                    if ($name === 'PAGE' || str_ends_with($name, '_PAGE')) {
                        $declarations[] = ['class' => $type->namespacedName->toString(), 'constant' => $name];
                    }
                }
            }
        }

        return $declarations;
    }

    /**
     * @param  Reflector<object>  $type
     * @return list<string>
     */
    private static function namesOf(Reflector $type): array
    {
        return $type->fileName()->map(fn (string $file) => array_column(
            array_filter(
                ScanCache::findings(new self(), [$file]),
                fn (array $declaration) => $declaration['class'] === $type->name(),
            ),
            'constant',
        ))->getOrElse([]);
    }
}
