<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Sessions\HookCallRecordHandler;
use App\Engine\States\StateStackHandler;
use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\MethodTypeReader;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Validators\Domains\ForeignCreationValidator;
use Tests\Architecture\Validators\Domains\HandlerAssertValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Only a command handler of the model's own domain, or a model, creates or changes a model. Each fault is
 * "path:line<TAB>Class::method changes Model::method".
 *
 * @extends CodeValidator<array{changes: list<string>, calls: list<array{target: string, caller: string, isHandler: bool, location: string}>}>
 */
final readonly class ModelChangeCallerValidator extends CodeValidator
{
    /**
     * The one class outside a command that changes a model: the state stack, which saves the frames it walks while it
     * answers a hook.
     */
    private const array EXCEPTIONS = [StateStackHandler::class, HookCallRecordHandler::class];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-change-caller:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $changes = [];
        $calls = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName === null || in_array((string) $class->namespacedName, self::EXCEPTIONS, true)) {
                continue;
            }

            if (ModelClassReader::isModel($class)) {
                array_push($changes, ...self::changesOf($class));
            } elseif (self::isModelName($file->code)) {
                array_push($calls, ...self::callsIn($file, $class));
            }
        }

        if ($changes === [] && $calls === []) {
            return [];
        }

        return [[
            'changes' => $changes,
            'calls' => $calls,
        ]];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $changes = array_flip(array_merge([], ...array_column($all, 'changes')));
        $faults = [];

        foreach (array_merge([], ...array_column($all, 'calls')) as $call) {
            $isChange = isset($changes[$call['target']]);

            if ($isChange && ! self::isDomainHandler($call)) {
                $faults[] = "{$call['location']}\t{$call['caller']} changes {$call['target']}";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Only a command handler of the model\'s own domain creates or changes it: dispatch that domain\'s command, or let '
            .'its handler make the change.';
    }

    /**
     * The methods of the model that create or change it, each as Model::method.
     *
     * @param  Class_  $model
     * @return list<string>
     */
    private static function changesOf(Class_ $model): array
    {
        $changes = array_filter($model->getMethods(), self::isChange(...));

        return array_values(
            array_map(static fn (ClassMethod $method): string => "{$model->namespacedName}::{$method->name}", $changes),
        );
    }

    /**
     * Whether the method creates or changes a record of its model.
     */
    private static function isChange(ClassMethod $method): bool
    {
        $isCreate = $method->isStatic() && $method->isPublic() && str_starts_with($method->name->toString(), 'create');

        return $isCreate || ModelMutationArgumentValidator::isMutation($method);
    }

    /**
     * Whether the text, a class name or a file's code, names a model, by the folder every model stands in.
     */
    private static function isModelName(string $text): bool
    {
        return str_contains($text, '\\Models\\');
    }

    /**
     * The calls in the class on a model, with the method they stand in.
     *
     * @param  ParsedFile  $file
     * @param  Class_  $class
     * @return list<array{target: string, caller: string, isHandler: bool, location: string}>
     */
    private static function callsIn(ParsedFile $file, Class_ $class): array
    {
        $isHandler = HandlerAssertValidator::isHandler($class);
        $found = [];

        foreach ($class->getMethods() as $method) {
            $types = new MethodTypeReader((string) $class->namespacedName, $method);

            $calls = [
                ...NodeIndex::findInstanceOf([$method], MethodCall::class),
                ...NodeIndex::findInstanceOf([$method], StaticCall::class),
            ];

            foreach ($calls as $call) {
                $receiver = $types->receiverOf($call);

                if ($receiver === null || ! self::isModelName($receiver) || ! $call->name instanceof Identifier) {
                    continue;
                }

                $found[] = [
                    'target' => "{$receiver}::{$call->name}",
                    'caller' => "{$class->namespacedName}::{$method->name}",
                    'isHandler' => $isHandler,
                    'location' => "{$file->path}:{$call->getStartLine()}",
                ];
            }
        }

        return $found;
    }

    /**
     * Whether the call stands in a command handler of the domain of the model it changes.
     *
     * @param  array{target: string, caller: string, isHandler: bool, location: string}  $call
     * @return bool
     */
    private static function isDomainHandler(array $call): bool
    {
        return $call['isHandler']
            && ForeignCreationValidator::domainOf($call['caller']) === ForeignCreationValidator::domainOf($call['target']);
    }

    // ----------[ Tests ]----------

    /**
     * A change made outside a handler of the model's domain is found.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a service that changes or creates a model is found; a handler that does, a read and a model are kept',
                        ['tests/Fixtures/ModelChangeCaller'],
                        [
                            "tests/Fixtures/ModelChangeCaller/LampService.php:14\tTests\\Fixtures\\ModelChangeCaller\\LampService::dim changes Tests\\Fixtures\\ModelChangeCaller\\Models\\Lamp::dim",
                            "tests/Fixtures/ModelChangeCaller/LampService.php:20\tTests\\Fixtures\\ModelChangeCaller\\LampService::add changes Tests\\Fixtures\\ModelChangeCaller\\Models\\Lamp::create",
                        ],
                    ),
                ];
            }
        };
    }
}
