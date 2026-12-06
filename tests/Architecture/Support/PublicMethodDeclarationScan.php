<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<array{class: string, method: string}> */
final class PublicMethodDeclarationScan implements FileScan
{
    public function key(): string
    {
        return 'public-method-declarations';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $declarations = [];

        foreach ((new NodeFinder())->findInstanceOf($file->statements, ClassLike::class) as $type) {
            if ($type->namespacedName === null) {
                continue;
            }

            foreach ($type->getMethods() as $method) {
                if ($method->isPublic() && ! ($type instanceof Trait_ && $method->isAbstract())) {
                    $declarations[] = [
                        'class' => $type->namespacedName->toString(),
                        'method' => $method->name->toLowerString(),
                    ];
                }
            }
        }

        return $declarations;
    }
}
