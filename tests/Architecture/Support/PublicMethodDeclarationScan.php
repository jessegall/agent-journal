<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<array{class: string, method: string}> */
final readonly class PublicMethodDeclarationScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'public-method-declarations';
    }

    public function collect(ParsedFile $file): array
    {
        $declarations = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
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

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
