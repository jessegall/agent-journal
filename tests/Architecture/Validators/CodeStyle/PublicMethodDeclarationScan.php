<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends CodeValidator<array{class: string, method: string}> */
final readonly class PublicMethodDeclarationScan extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'public-method-declarations';
    }

    #[Override]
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
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
