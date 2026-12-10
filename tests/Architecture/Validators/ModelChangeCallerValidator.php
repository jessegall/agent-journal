<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CallGraphScan;
use Tests\Architecture\Support\ModelFileList;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds every call into a model change made outside a command handler and the models: a public model method that
 * writes its rows, a model's or trait's method that reaches one, or one of Eloquent's own writes on a model or query.
 *
 * @phpstan-type CallerFact array{kind: 'edge'|'change'|'entry'|'class', from: string, to: string}
 *
 * @extends ArchitectureValidator<CallerFact>
 */
final readonly class ModelChangeCallerValidator extends ArchitectureValidator
{
    /**
     * Eloquent's own methods that write rows, on a model or a query.
     */
    private const array ELOQUENT_WRITES = [
        'save', 'saveQuietly', 'saveOrFail', 'push', 'pushQuietly', 'delete', 'deleteQuietly', 'deleteOrFail',
        'forceDelete', 'update', 'updateQuietly', 'updateOrFail', 'increment', 'decrement', 'touch', 'insert',
        'insertOrIgnore', 'insertGetId', 'upsert', 'create', 'forceCreate', 'firstOrCreate', 'updateOrCreate', 'restore',
    ];

    /**
     * The bus, the model machinery and the state engine keep rows of their own, which belong to no command: the engine
     * saves the stack it holds under its own lock on every push and fact delivery.
     */
    private const array MACHINERY = ['App\\Bus\\', 'App\\Models\\Support\\', 'App\\States\\Engine\\'];

    // ----------[ Rule ]----------

    /**
     * The facts rest on the models' types, so the key holds a digest of every model file.
     */
    public function key(): string
    {
        return 'model-change-caller:1-'.ModelFileList::digest();
    }

    /**
     * @return list<string>
     */
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/CallGraphScan.php'),
            base_path('tests/Architecture/Support/MethodTypeReader.php'),
        ];
    }

    public function message(): string
    {
        return 'Move the change into the command that makes it, and dispatch or yield that command:';
    }

    /**
     * The call graph facts of the file, and each class it declares.
     *
     * @return list<CallerFact>
     */
    public function collect(ParsedFile $file): array
    {
        $facts = array_map(self::withoutLine(...), new CallGraphScan()->collect($file));

        foreach (array_filter($file->classNames(), ParsedFile::isExistingClass(...)) as $class) {
            $facts[] = ['kind' => 'class', 'from' => $class, 'to' => $class];
        }

        return $facts;
    }

    /**
     * Each method outside a handler and the models that calls a change, as "Caller::method calls Model::change".
     *
     * @param  array<string, list<CallerFact>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $edges = [];
        $changes = [];
        $classes = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            match ($fact['kind']) {
                'edge' => $edges[] = $fact,
                'change' => $changes[$fact['from']] = true,
                'class' => $classes[] = $fact['from'],
                'entry' => null,
            };
        }

        $changes = self::withChangesReachedByModels($edges, $changes);
        $handlerTraits = self::handlerTraitsOf($classes);
        $findings = [];

        foreach ($edges as $edge) {
            $isCall = self::isChange($edge['to'], $changes)
                && ! self::isAllowedToChange(self::classOf($edge['from']), $handlerTraits);

            if ($isCall) {
                $findings[] = "{$edge['from']} calls ".self::shortNameOf($edge['to']);
            }
        }

        $findings = array_values(array_unique($findings));
        sort($findings);

        return $findings;
    }

    /**
     * @param  array{kind: 'edge'|'change'|'entry', from: string, to: string, line: int}  $fact
     * @return CallerFact
     */
    private static function withoutLine(array $fact): array
    {
        return ['kind' => $fact['kind'], 'from' => $fact['from'], 'to' => $fact['to']];
    }

    /**
     * A model's or a model trait's method that calls a change is a change too, such as a generated API method.
     *
     * @param  list<CallerFact>  $edges
     * @param  array<string, true>  $changes
     * @return array<string, true>
     */
    private static function withChangesReachedByModels(array $edges, array $changes): array
    {
        do {
            $added = false;

            foreach ($edges as $edge) {
                $isNew = ! isset($changes[$edge['from']]) && self::isModelCode(self::classOf($edge['from']));

                if ($isNew && self::isChange($edge['to'], $changes)) {
                    $changes[$edge['from']] = true;
                    $added = true;
                }
            }
        } while ($added);

        return $changes;
    }

    /**
     * @param  array<string, true>  $changes
     */
    private static function isChange(string $method, array $changes): bool
    {
        if (isset($changes[$method])) {
            return true;
        }

        $class = self::classOf($method);

        if (! ParsedFile::isLoadable($class)) {
            return false;
        }

        $isEloquent = ParsedFile::matchesType($class, Model::class) || ParsedFile::matchesType($class, Builder::class)
            || ParsedFile::matchesType($class, QueryBuilder::class);

        return $isEloquent && in_array(self::nameOf($method), self::ELOQUENT_WRITES, true);
    }

    /**
     * @param  array<string, true>  $handlerTraits
     */
    private static function isAllowedToChange(string $class, array $handlerTraits): bool
    {
        foreach (self::MACHINERY as $prefix) {
            if (str_starts_with($class, $prefix)) {
                return true;
            }
        }

        $isHandlerCode = ParsedFile::extendsType($class, CommandHandler::class) || isset($handlerTraits[$class]);

        return $isHandlerCode || self::isModelCode($class);
    }

    /**
     * The traits that command handlers use and no other class does, each with the traits it uses in turn.
     *
     * @param  list<string>  $classes
     * @return array<string, true>
     */
    private static function handlerTraitsOf(array $classes): array
    {
        $ofHandlers = [];
        $ofOthers = [];

        foreach (array_filter($classes, ParsedFile::isLoadable(...)) as $class) {
            $traits = self::traitsUsedBy(ParsedFile::reflectionOf($class));

            if (ParsedFile::extendsType($class, CommandHandler::class)) {
                array_push($ofHandlers, ...$traits);

                continue;
            }

            array_push($ofOthers, ...$traits);
        }

        return array_fill_keys(array_diff($ofHandlers, $ofOthers), true);
    }

    /**
     * The traits the class uses, those its traits use included.
     *
     * @param  Reflector<object>  $class
     * @return list<string>
     */
    private static function traitsUsedBy(Reflector $class): array
    {
        $names = [];

        foreach ($class->traits() as $trait) {
            $names[] = $trait->name();
            array_push($names, ...self::traitsUsedBy($trait));
        }

        return $names;
    }

    /**
     * Whether the class is a model or a trait of the models.
     */
    private static function isModelCode(string $class): bool
    {
        return ParsedFile::extendsType($class, Model::class) || str_contains($class, '\\Models\\');
    }

    private static function classOf(string $method): string
    {
        return explode('::', $method)[0];
    }

    private static function nameOf(string $method): string
    {
        return explode('::', $method)[1] ?? '';
    }

    private static function shortNameOf(string $method): string
    {
        $names = explode('\\', $method);

        return end($names);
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
                return [new FixtureCase('a change called outside a handler is found and one in a handler is not', ['tests/Fixtures/CompositeSteps'], ['Tests\Fixtures\CompositeSteps\Commands\OrderPacker::discard calls Model::delete', 'Tests\Fixtures\CompositeSteps\Commands\OrderPacker::repack calls Order::unpack'])];
            }
        };
    }
}
