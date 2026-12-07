<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Bus\Contracts\Pipe;
use App\Bus\Contracts\PipelineDefinition;
use App\Bus\Pipelines\Support\PipelineRunner;
use App\Processes\Support\PipelineAdapter;
use App\States\Support\StateLoading\StateBuilder;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Illuminate\Contracts\Container\Container;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A pipeline is the definition of a run of steps, or the adapter that runs one; a pipe is one step and never runs a
 * pipeline, not even through a service it is given, save the state builder. Nesting, repetition and
 * choice are steps of a definition: a nested pipeline, or a Step listed inline.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every class of Core, the domains and the module fixtures.')]
final class PipelineRulesTest extends TestCase
{
    /**
     * The verbs a pipeline's name may start with; a new pipeline that does something else adds its verb here.
     */
    private const array VERBS = [
        'Analyse', 'Build', 'Cast', 'Check', 'Count', 'Execute', 'Find', 'Finish', 'Read', 'Reply', 'Resolve', 'Run',
        'Scan', 'Start', 'Supervise', 'Write',
    ];

    /**
     * The one service a pipe may reach although it runs a pipeline: building an agent's state is a pipeline the user
     * asked for, and restoring a stack inside the hook pipeline builds each of its states (question
     * 43).
     */
    private const array STATE_BUILDING = [StateBuilder::class];

    public function test_every_class_named_a_pipeline_is_a_definition_and_no_pipe(): void
    {
        $wronglyNamed = array_values(array_filter(
            self::classes(),
            fn (string $class): bool => str_ends_with($class, 'Pipeline')
                && (Reflector::of($class)->isSubclassOf(Pipe::class)
                    || ! Reflector::of($class)->isSubclassOf(PipelineDefinition::class)),
        ));

        $this->assertNoResults($wronglyNamed);
    }

    /**
     * A pipeline's name says what it does: a verb and its object, such as ReadListPipeline.
     */
    public function test_every_pipeline_is_named_by_what_it_does(): void
    {
        $vague = [];

        foreach (self::classes() as $class) {
            $name = substr($class, strrpos($class, '\\') + 1);
            $startsWithVerb = preg_match('/^[A-Z][a-z]+/', $name, $firstWord) === 1
                && in_array($firstWord[0], self::VERBS, true);

            if (Reflector::of($class)->isSubclassOf(PipelineDefinition::class) && ! $startsWithVerb) {
                $vague[] = $class;
            }
        }

        $this->assertNoResults($vague);
    }

    public function test_no_pipe_runs_a_pipeline(): void
    {
        $running = [];

        foreach (self::classes() as $class) {
            $type = Reflector::of($class);
            $isAdapter = $type->is(PipelineAdapter::class);
            $isPipe = $type->is(Pipe::class);

            if ($isPipe && ! $isAdapter && self::reachesPipelines($class, [])) {
                $running[] = $class;
            }
        }

        $this->assertNoResults($running);
    }

    /**
     * The runner builds a pipe once and keeps it, so under a long-lived server a pipe outlives the request it was built
     * in. A container it was given then is that first request's, or the worker's, and what it makes from it belongs to
     * no request in hand: a pipe asks the container of the moment instead (Container::getInstance()).
     */
    public function test_no_pipe_keeps_a_container(): void
    {
        $keeping = [];

        foreach (self::classes() as $class) {
            if (Reflector::of($class)->is(Pipe::class) && self::takesAContainer($class)) {
                $keeping[] = $class;
            }
        }

        $this->assertNoResults($keeping);
    }

    /**
     * @param  class-string  $class
     */
    private static function takesAContainer(string $class): bool
    {
        $parameters = Reflector::of($class)->constructor()
            ->map(fn (ReflectedMethod $constructor) => $constructor->parameters())
            ->getOrElse([]);

        foreach ($parameters as $parameter) {
            $isContainer = $parameter->type()
                ->filter(fn (DeclaredType $declared) => $declared->isNamed() && ! $declared->isBuiltin())
                ->flatMap(fn (DeclaredType $declared) => Reflector::find($declared->name()))
                ->filter(fn (Reflector $given) => $given->is(Container::class))
                ->isDefined();

            if ($isContainer) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the class, or a class it is given through its constructor at any depth, takes the pipeline runner or a
     * pipeline adapter.
     *
     * @param  class-string  $class
     * @param  array<class-string, true>  $seen
     */
    private static function reachesPipelines(string $class, array $seen): bool
    {
        $seen[$class] = true;
        $parameters = Reflector::of($class)->constructor()
            ->map(fn (ReflectedMethod $constructor) => $constructor->parameters())
            ->getOrElse([]);

        foreach ($parameters as $parameter) {
            $type = $parameter->type()
                ->filter(fn (DeclaredType $declared) => $declared->isNamed() && ! $declared->isBuiltin());

            if ($type->isEmpty()) {
                continue;
            }

            $given = $type->get()->name();
            $givenType = Reflector::find($given);

            if (in_array($given, self::STATE_BUILDING, true)) {
                continue;
            }

            if ($given === PipelineRunner::class
                || $givenType->filter(fn (Reflector $found) => $found->isSubclassOf(PipelineAdapter::class))
                    ->isDefined()) {
                return true;
            }

            if (! isset($seen[$given])
                && Reflector::exists($given)
                && Reflector::of($given)->isClass()
                && self::reachesPipelines($given, $seen)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<class-string>
     */
    private static function classes(): array
    {
        $classes = [];
        $folders = [app_path(), ...DomainFileReader::domainCode(), base_path('tests/Fixtures/Modules')];

        foreach (DomainFileReader::in($folders) as $file) {
            $source = (string) file_get_contents($file);
            $namespace = preg_match('/^namespace ([^;]+);/m', $source, $namespaceMatch) === 1;
            $name = preg_match('/^(?:final |abstract )?(?:readonly )?class (\w+)/m', $source, $nameMatch) === 1;

            if ($namespace && $name) {
                /**
                 * @var class-string $class
                 */
                $class = $namespaceMatch[1].'\\'.$nameMatch[1];
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
