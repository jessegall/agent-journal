<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each place a file builds an object of a class by name: a new, or a static from, collect or factory call, and
 * whether it stands in an asResource() method.
 *
 * @implements FileScan<array{class: string, inAsResource: bool, place: string}>
 */
final readonly class ResourceBuildScan implements FileScan
{
    private const array BUILDING_METHODS = ['from', 'collect', 'factory'];

    public function key(): string
    {
        return 'resource-build-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $builds = [];
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);
        $finder = new NodeFinder();
        $asResourceBuilds = [];

        foreach ($finder->findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if ($method->name->toString() === 'asResource') {
                array_push($asResourceBuilds, ...$finder->find($method->stmts ?? [], self::isBuild(...)));
            }
        }

        foreach ($finder->find($file->statements, self::isBuild(...)) as $build) {
            $builds[] = [
                'class' => self::builtClassOf($build),
                'inAsResource' => in_array($build, $asResourceBuilds, true),
                'place' => "{$path}:{$build->getStartLine()}",
            ];
        }

        return $builds;
    }

    private static function isBuild(Node $node): bool
    {
        if ($node instanceof New_) {
            return $node->class instanceof Name;
        }

        return $node instanceof StaticCall
            && $node->class instanceof Name
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::BUILDING_METHODS, true);
    }

    private static function builtClassOf(Node $build): string
    {
        $class = $build instanceof New_ || $build instanceof StaticCall ? $build->class : null;

        return $class instanceof Name ? $class->toString() : '';
    }
}
