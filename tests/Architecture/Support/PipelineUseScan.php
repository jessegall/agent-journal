<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Where pipelines are named, read from the syntax tree: "<pipeline> steps <class>" for each class a pipeline's pipes()
 * names, and "<file class> names <class>" for each class named anywhere else, so a pipeline run directly is told
 * apart from one that is only another pipeline's step.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PipelineUseScan extends ArchitectureValidator
{
    private const string DEFINITION = 'App\\Bus\\Contracts\\PipelineDefinition';

    public function key(): string
    {
        return 'pipeline-uses-1';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $class) {
            $name = (string) $class->namespacedName?->toString();
            $implements = $class instanceof Stmt\Class_ ? $class->implements : [];
            $isPipeline = array_any(
                $implements,
                fn (Node\Name $interface) => $interface->toString() === self::DEFINITION,
            );

            foreach ($class->getMethods() as $method) {
                $verb = $isPipeline && $method->name->toString() === 'pipes' ? 'steps' : 'names';

                foreach (self::namedClasses($method->stmts ?? []) as $named) {
                    $results[] = "{$name} {$verb} {$named}";
                }
            }

            if ($isPipeline) {
                $results[] = "{$name} is a pipeline";
            }
        }

        return array_values(array_unique($results));
    }

    /**
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function namedClasses(array $statements): array
    {
        $named = [];

        foreach (NodeIndex::findInstanceOf($statements, Expr\ClassConstFetch::class) as $fetch) {
            $isClassName = $fetch->name instanceof Node\Identifier && $fetch->name->toString() === 'class';

            if ($fetch->class instanceof Node\Name && $isClassName) {
                $named[] = $fetch->class->toString();
            }
        }

        return $named;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a small pipeline one other runs is named with the pipeline to merge it into', ['tests/Fixtures/Pipelines/Merged'], ['Tests\Fixtures\Pipelines\Merged\CountAfterTwoWordsPipeline steps Tests\Fixtures\Pipelines\Merged\DropTwoWordsPipeline', 'Tests\Fixtures\Pipelines\Merged\CountAfterTwoWordsPipeline steps Tests\Fixtures\Pipelines\CountWord', 'Tests\Fixtures\Pipelines\Merged\CountAfterTwoWordsPipeline is a pipeline', 'Tests\Fixtures\Pipelines\Merged\DropTwoWordsPipeline steps Tests\Fixtures\Pipelines\DropFirstWord', 'Tests\Fixtures\Pipelines\Merged\DropTwoWordsPipeline is a pipeline'])];
    }
}
