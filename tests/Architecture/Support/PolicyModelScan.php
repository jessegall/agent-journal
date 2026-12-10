<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Access\Contracts\Policy;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<array{policy: string, model: string, line: int}> */
final readonly class PolicyModelScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'policy-model-1';
    }

    public function collect(ParsedFile $file): array
    {
        $models = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName ?? null;

            if ($name === null || ! array_any($class->implements, self::isPolicy(...))) {
                continue;
            }

            $model = $this->modelOf($class);

            if ($model !== null) {
                $models[] = ['policy' => $name->toString(), 'model' => $model, 'line' => $class->getStartLine()];
            }
        }

        return $models;
    }

    private static function isPolicy(Name $interface): bool
    {
        return ParsedFile::matchesType($interface->toString(), Policy::class);
    }

    private function modelOf(Class_ $class): string|null
    {
        $method = $class->getMethod('model');
        $statement = $method?->stmts[0] ?? null;
        $reference = $statement instanceof Return_ ? $statement->expr : null;

        if ($reference instanceof ClassConstFetch
            && $reference->name instanceof Identifier
            && $reference->name->toLowerString() === 'class'
            && $reference->class instanceof Name) {
            return $reference->class->toString();
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a model has one policy', ['tests/Fixtures/PolicyAccess'], [['policy' => 'Tests\Fixtures\PolicyAccess\ArchivePolicy', 'model' => 'Tests\Fixtures\Modules\Notes\Models\Note', 'line' => 10], ['policy' => 'Tests\Fixtures\PolicyAccess\NotebookPolicy', 'model' => 'Tests\Fixtures\Modules\Notes\Models\Note', 'line' => 10]]), new FixtureCase('the scan finds two policies for one model', ['tests/Fixtures/PolicyAccess'], [['policy' => 'Tests\Fixtures\PolicyAccess\ArchivePolicy', 'model' => 'Tests\Fixtures\Modules\Notes\Models\Note', 'line' => 10], ['policy' => 'Tests\Fixtures\PolicyAccess\NotebookPolicy', 'model' => 'Tests\Fixtures\Modules\Notes\Models\Note', 'line' => 10]])];
            }
        };
    }
}
