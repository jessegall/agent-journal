<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Where pipelines are named, read from the syntax tree: "<pipeline> steps <class>" for each class a pipeline's pipes()
 * names, and "<file class> names <class>" for each class named anywhere else, so a pipeline run directly is told
 * apart from one that is only another pipeline's step.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PipelineUseScan extends ArchitectureValidator
{
    private const string DEFINITION = 'App\Deprecated\Bus\Contracts\PipelineDefinition';

    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * A small pipeline that only one other pipeline runs is merged into it, so a reader need not open it to see its steps:
     * a pipeline with fewer than four pipes that is a step of exactly one pipeline and is named nowhere else is refused,
     * read from the syntax tree, with the pipeline to merge it into.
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
                return [new FixtureCase('a small pipeline one other runs is named with the pipeline to merge it into', ['tests/Deprecated/Fixtures/Pipelines/Merged'], ['Tests\Fixtures\Pipelines\Merged\CountAfterTwoWordsPipeline steps Tests\Fixtures\Pipelines\Merged\DropTwoWordsPipeline', 'Tests\Fixtures\Pipelines\Merged\CountAfterTwoWordsPipeline steps Tests\Fixtures\Pipelines\CountWord', 'Tests\Fixtures\Pipelines\Merged\CountAfterTwoWordsPipeline is a pipeline', 'Tests\Fixtures\Pipelines\Merged\DropTwoWordsPipeline steps Tests\Fixtures\Pipelines\DropFirstWord', 'Tests\Fixtures\Pipelines\Merged\DropTwoWordsPipeline is a pipeline'])];
            }

            private const int FEWEST_PIPES = 4;

            public function test_no_small_pipeline_is_the_step_of_only_one_other(): void
            {
                $this->assertNoResults($this->mergeableIn([base_path('app'), ...DomainFileReader::domainCode()]));
            }

            public function test_a_small_pipeline_one_other_runs_is_named_with_the_pipeline_to_merge_it_into(): void
            {
                $this->assertSame(
                    ['Tests\Fixtures\Pipelines\Merged\DropTwoWordsPipeline'],
                    self::locationsOf($this->mergeableIn([base_path('tests/Deprecated/Fixtures/Pipelines/Merged')])),
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function mergeableIn(array $folders): array
            {
                $pipelines = [];
                $users = [];
                $named = [];

                foreach (ArchitectureTester::findingsInFolders(PipelineUseScan::class, $folders) as $found) {
                    foreach ($found as $result) {
                        [$subject, $verb, $object] = explode(' ', $result, 3);
                        match ($verb) {
                            'steps' => $users[$object][$subject] = true,
                            'names' => $named[$object] = true,
                            default => $pipelines[$subject] = true,
                        };
                    }
                }

                $faults = [];

                foreach (array_keys($pipelines) as $pipeline) {
                    $runners = array_keys($users[$pipeline] ?? []);

                    if (count($runners) !== 1 || isset($named[$pipeline])) {
                        continue;
                    }

                    $definition = $this->app->make($pipeline);
                    assert($definition instanceof PipelineDefinition);
                    $count = count($definition->pipes());

                    if ($count < self::FEWEST_PIPES) {
                        $faults[] = "{$pipeline} has {$count} pipes and only {$runners[0]} runs it: merge its pipes into that one";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}
