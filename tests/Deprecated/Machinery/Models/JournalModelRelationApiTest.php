<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Models\Support\JournalModel;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;
use Throwable;

/**
 * Every method of every root model's generated relation API runs against the database on a record that has no
 * children: a get by id or of a has-one refuses, a has answers no, a count answers zero, a list is an empty collection,
 * a delete refuses, and a create names a constructor its child has.
 */
#[TestsMachinery(JournalModel::class)]
#[TimeLimit(seconds: 60, reason: 'It runs every generated query of every root model.')]
final class JournalModelRelationApiTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * Every domain, as the API of every root model of each is called.
     *
     * @return list<class-string>
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(...require dirname(__DIR__, 3).'/bootstrap/domains.php');
    }

    public function test_every_generated_method_runs_on_a_record_without_children(): void
    {
        $this->journal->owner()->agent('Main');
        $agent = $this->journal->agentCalled('Main');
        $this->journal->actAsAgentIds($agent->id, $this->journal->sessionOf('Main')->id);
        $faults = [];
        $generated = self::generatedMethods();
        $this->assertGreaterThan(30, count($generated));

        foreach ($generated as $class => $methods) {
            foreach ($methods as $method) {
                $fault = $this->faultOf(self::recordOf($class), $method);

                if ($fault !== '') {
                    $faults[] = "{$class}::{$method->name()}: {$fault}";
                }
            }
        }

        $this->assertSame([], $faults);
    }

    /**
     * What is wrong with the method's answer, or an empty string.
     */
    private function faultOf(Model $record, ReflectedMethod $method): string
    {
        $name = $method->name();

        if (self::makesChild($method)) {
            return self::constructorFaultOf($method);
        }

        try {
            $result = DB::transaction(static fn () => $method->invokeOn($record, ...self::argumentsOf($method)));
        } catch (ModelNotFoundException) {
            return self::refuses($method) ? '' : 'refused';
        } catch (MissingAttributeException $missing) {
            return self::retriedFaultOf($record, $method, $missing);
        } catch (Throwable $failure) {
            return $failure::class.': '.Str::limit($failure->getMessage(), 200);
        }

        return match (true) {
            self::refuses($method) => 'did not refuse',
            str_starts_with($name, 'has') => $result === false ? '' : 'did not answer no',
            str_starts_with($name, 'count') => $result === 0 ? '' : 'did not count zero',
            default => $result instanceof Collection && $result->isEmpty() ? '' : 'did not give an empty collection',
        };
    }

    /**
     * Whether the method refuses on a record without children: one that hands back one record (a get by id or of a
     * has-one) and one that changes a child (a delete).
     */
    private static function refuses(ReflectedMethod $method): bool
    {
        $type = $method->returnType()->get();

        return $type->isVoid() || ($type->namesClass() && Reflector::extendsType($type->className(), Model::class));
    }

    /**
     * Whether the method makes a child: its doc says so, as every generated create method's does.
     */
    private static function makesChild(ReflectedMethod $method): bool
    {
        return str_contains($method->documentationComment()->getOrElse(''), 'Makes a');
    }

    /**
     * The fault of the method once the column it read from the record is given a value, as a relation keyed on
     * another column than the id needs.
     */
    private function retriedFaultOf(Model $record, ReflectedMethod $method, MissingAttributeException $missing): string
    {
        preg_match('/attribute \[(\w+)\]/', $missing->getMessage(), $found);
        $record->setAttribute($found[1], (string) Str::ulid());

        return $this->faultOf($record, $method);
    }

    /**
     * @return list<mixed>
     */
    private static function argumentsOf(ReflectedMethod $method): array
    {
        return array_map(self::argumentFor(...), $method->parameters());
    }

    private static function argumentFor(ReflectedParameter $parameter): mixed
    {
        $type = $parameter->type()->get()->name();

        return match (true) {
            $type === 'string' => (string) Str::ulid(),
            $type === 'array' => [(string) Str::ulid()],
            $type === 'int' => 100,
            $type === ActorReference::class => ActorReference::forAgent((string) Str::ulid()),
            default => null,
        };
    }

    /**
     * The constructor the create method forwards to, read from its body, must exist on the child.
     */
    private static function constructorFaultOf(ReflectedMethod $method): string
    {
        $lines = file($method->fileName()->get()) ?: [];
        $body = self::bodyOf($lines, $method->startLine());

        if (preg_match('/(\w+)::(\w+)\(/', $body, $call) !== 1) {
            return 'calls no constructor';
        }

        $imports = implode('', $lines);
        $found = preg_match('/^use ([\w\\\\]+\\\\'.$call[1].');/m', $imports, $import) === 1;

        return $found && self::hasMethod($import[1], $call[2]) ? '' : "calls {$call[1]}::{$call[2]}, which does not exist";
    }

    /**
     * The lines of a method from the one after its start to its closing brace.
     *
     * @param  list<string>  $lines
     */
    private static function bodyOf(array $lines, int $start): string
    {
        $rest = array_slice($lines, $start);
        $end = array_search("    }\n", $rest, true);

        return implode('', array_slice($rest, 0, $end === false ? count($rest) : $end));
    }

    /**
     * A record of the model with an id of its own and no children.
     *
     * @param  class-string<Model>  $class
     */
    private static function recordOf(string $class): Model
    {
        $record = new $class();
        $record->setAttribute($record->getKeyName(), (string) Str::ulid());
        $record->exists = true;

        return $record;
    }

    /**
     * The methods of each root model's relation API, by model.
     *
     * @return array<class-string<Model>, list<ReflectedMethod>>
     */
    private static function generatedMethods(): array
    {
        $found = [];
        $apis = [
            ...glob(base_path('app/*/Models/Concerns/Api/*RelationApi.php')) ?: [],
            ...glob(base_path('app/*/*/Models/Concerns/Api/*RelationApi.php')) ?: [],
            ...glob(base_path('domain/*/src/Models/Concerns/Api/*RelationApi.php')) ?: [],
        ];

        foreach ($apis as $path) {
            $class = self::modelOf($path);
            $found[$class] = array_values(array_filter(Reflector::of($class)->methods(), self::isGenerated(...)));
        }

        return $found;
    }

    /**
     * @return class-string<Model>
     */
    private static function modelOf(string $path): string
    {
        $code = (string) file_get_contents($path);
        preg_match('/^namespace ([^;]+)\\\\Concerns\\\\Api;/m', $code, $namespace);
        $class = $namespace[1].'\\'.substr(basename($path, '.php'), 0, -strlen('RelationApi'));

        /** @var class-string<Model> $class */
        return $class;
    }

    private static function isGenerated(ReflectedMethod $method): bool
    {
        return $method->isPublic() && str_contains($method->fileName()->getOrElse(''), '/Models/Concerns/Api/');
    }

    private static function hasMethod(string $class, string $method): bool
    {
        return Reflector::isExistingClass($class) && Reflector::of($class)->hasMethod($method);
    }
}
