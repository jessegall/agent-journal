<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Deprecated\Processes\Support\PipelineAdapter;
use App\Deprecated\States\Support\StateLoading\StateBuilder;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Illuminate\Contracts\Container\Container;
use PhpOption\Option;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A pipeline is the definition of a run of steps, or the adapter that runs one; a pipe is one step and never runs a
 * pipeline, not even through a service it is given, save the state builder, and never keeps a container. Each fault is
 * "rule<TAB>class".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PipelineRulesValidator extends ArchitectureValidator
{
    public const string WRONGLY_NAMED = 'wrongly-named';

    public const string VAGUE_NAME = 'vague-name';

    public const string RUNS_PIPELINE = 'runs-pipeline';

    public const string KEEPS_CONTAINER = 'keeps-container';

    /**
     * The verbs a pipeline's name may start with; a new pipeline that does something else adds its verb here.
     */
    private const array VERBS = [
        'Analyse', 'Build', 'Cast', 'Check', 'Count', 'Execute', 'Find', 'Finish', 'Read', 'Reply', 'Resolve', 'Run',
        'Scan', 'Start', 'Supervise', 'Write',
    ];

    /**
     * The one service a pipe may reach although it runs a pipeline: building an agent's state is a pipeline the user
     * asked for, and restoring a stack inside the hook pipeline builds each of its states.
     */
    private const array STATE_BUILDING = [StateBuilder::class];

    private const string FIRST_WORD = '/^[A-Z][a-z]+/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'pipeline-rules:1';
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [base_path('app'), ...self::domainCode(), base_path('tests/Deprecated/Fixtures/Modules')];
    }

    public function collect(ParsedFile $file): array
    {
        $classes = array_filter($file->reflectors(), self::isPlainClass(...));
        $faults = array_map(self::faultsOf(...), $classes);

        return array_merge([], ...$faults);
    }

    public function message(): string
    {
        return 'Name a pipeline definition for what it does, and keep every pipe from running a pipeline or holding a '
            .'container.';
    }

    /**
     * @param  Reflector<object>  $class
     */
    private static function isPlainClass(Reflector $class): bool
    {
        return $class->isClass();
    }

    /**
     * @param  Reflector<object>  $class
     * @return list<string>
     */
    private static function faultsOf(Reflector $class): array
    {
        $name = $class->name();
        $isPipe = $class->is(Pipe::class);
        $isDefinition = $class->isSubclassOf(PipelineDefinition::class);
        $faults = [];

        if (str_ends_with($name, 'Pipeline') && ($class->isSubclassOf(Pipe::class) || ! $isDefinition)) {
            $faults[] = self::WRONGLY_NAMED."\t{$name}";
        }

        if ($isDefinition && ! self::startsWithVerb($class)) {
            $faults[] = self::VAGUE_NAME."\t{$name}";
        }

        if ($isPipe && ! $class->is(PipelineAdapter::class) && self::reachesPipelines($class, [])) {
            $faults[] = self::RUNS_PIPELINE."\t{$name}";
        }

        if ($isPipe && self::takesAContainer($class)) {
            $faults[] = self::KEEPS_CONTAINER."\t{$name}";
        }

        return $faults;
    }

    /**
     * @param  Reflector<object>  $class
     */
    private static function startsWithVerb(Reflector $class): bool
    {
        $isWord = self::regexMatch(self::FIRST_WORD, $class->shortName(), $firstWord) === 1;

        return $isWord && in_array($firstWord[0], self::VERBS, true);
    }

    /**
     * @param  Reflector<object>  $class
     */
    private static function takesAContainer(Reflector $class): bool
    {
        return array_any(self::parametersOf($class), self::isContainer(...));
    }

    private static function isContainer(ReflectedParameter $parameter): bool
    {
        $given = self::classTypeOf($parameter)->map(self::nameOfType(...))->flatMap(self::reflectorNamed(...));

        return $given->filter(self::isContainerType(...))->isDefined();
    }

    /**
     * @param  Reflector<object>  $given
     */
    private static function isContainerType(Reflector $given): bool
    {
        return $given->is(Container::class);
    }

    /**
     * Whether the class, or a class it is given through its constructor at any depth, takes the pipeline runner or a
     * pipeline adapter.
     *
     * @param  Reflector<object>  $class
     * @param  array<string, true>  $seen
     */
    private static function reachesPipelines(Reflector $class, array $seen): bool
    {
        $seen[$class->name()] = true;

        foreach (self::parametersOf($class) as $parameter) {
            $type = self::classTypeOf($parameter);

            if ($type->isEmpty()) {
                continue;
            }

            $given = $type->get()->name();

            if (in_array($given, self::STATE_BUILDING, true)) {
                continue;
            }

            if (self::runsPipelines($given) || self::reachesThrough($given, $seen)) {
                return true;
            }
        }

        return false;
    }

    private static function runsPipelines(string $given): bool
    {
        $isAdapter = self::reflectorNamed($given)->filter(self::isAdapter(...))->isDefined();

        return $given === PipelineRunner::class || $isAdapter;
    }

    /**
     * @param  Reflector<object>  $found
     */
    private static function isAdapter(Reflector $found): bool
    {
        return $found->isSubclassOf(PipelineAdapter::class);
    }

    /**
     * @param  array<string, true>  $seen
     */
    private static function reachesThrough(string $given, array $seen): bool
    {
        if (isset($seen[$given]) || ! ParsedFile::isExistingClass($given)) {
            return false;
        }

        $reflector = ParsedFile::reflectionOf($given);

        return $reflector->isClass() && self::reachesPipelines($reflector, $seen);
    }

    /**
     * @param  Reflector<object>  $class
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(Reflector $class): array
    {
        return $class->constructor()->map(self::parametersOfMethod(...))->getOrElse([]);
    }

    /**
     * @return list<ReflectedParameter>
     */
    private static function parametersOfMethod(ReflectedMethod $constructor): array
    {
        return $constructor->parameters();
    }

    /**
     * @return Option<DeclaredType>
     */
    private static function classTypeOf(ReflectedParameter $parameter): Option
    {
        return $parameter->type()->filter(self::isClassType(...));
    }

    private static function nameOfType(DeclaredType $declared): string
    {
        return $declared->name();
    }

    private static function isClassType(DeclaredType $declared): bool
    {
        return $declared->isNamed() && ! $declared->isBuiltin();
    }

    /**
     * @return Option<Reflector<object>>
     */
    private static function reflectorNamed(string $name): Option
    {
        return Option::fromValue(ParsedFile::isLoadable($name) ? ParsedFile::reflectionOf($name) : null);
    }

    // ----------[ Tests ]----------

    /**
     * A pipeline is the definition of a run of steps, or the adapter that runs one; a pipe is one step and never runs a
     * pipeline, not even through a service it is given, save the state builder. Nesting, repetition and
     * choice are steps of a definition: a nested pipeline, or a Step listed inline.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            public function test_every_class_named_a_pipeline_is_a_definition_and_no_pipe(): void
            {
                $this->assertNoResults(self::classesBreaking(PipelineRulesValidator::WRONGLY_NAMED));
            }

            /**
             * A pipeline's name says what it does: a verb and its object, such as ReadListPipeline.
             */
            public function test_every_pipeline_is_named_by_what_it_does(): void
            {
                $this->assertNoResults(self::classesBreaking(PipelineRulesValidator::VAGUE_NAME));
            }

            public function test_no_pipe_runs_a_pipeline(): void
            {
                $this->assertNoResults(self::classesBreaking(PipelineRulesValidator::RUNS_PIPELINE));
            }

            /**
             * The runner builds a pipe once and keeps it, so under a long-lived server a pipe outlives the request it was built
             * in. A container it was given then is that first request's, or the worker's, and what it makes from it belongs to
             * no request in hand: a pipe asks the container of the moment instead (Container::getInstance()).
             */
            public function test_no_pipe_keeps_a_container(): void
            {
                $this->assertNoResults(self::classesBreaking(PipelineRulesValidator::KEEPS_CONTAINER));
            }

            /**
             * The classes the project holds that break the rule.
             *
             * @return list<string>
             */
            private static function classesBreaking(string $rule): array
            {
                $faults = ArchitectureTester::findingsOf(PipelineRulesValidator::class);
                $broken = array_filter($faults, fn (string $fault) => str_starts_with($fault, "{$rule}\t"));

                return array_values(array_map(fn (string $fault) => substr($fault, strlen($rule) + 1), $broken));
            }
        };
    }
}
