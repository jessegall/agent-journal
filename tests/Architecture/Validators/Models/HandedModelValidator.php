<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\RootModel;
use App\Engine\States\KnownFrameReader;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Domains\HandlerAssertValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\ResourceParameterWriter;

/**
 * A class a model's values are handed to, such as a reader, a formatter or a calculator, takes the model's Resource, so it
 * cannot change the record. A value class made from a model and a page of the model's own domain read it themselves. Each
 * fault is "path:line<TAB>Class::method takes the model Name".
 *
 * @extends CodeValidator<string>
 */
final readonly class HandedModelValidator extends CodeValidator
{
    /**
     * The classes that read a record themselves: a model, and a value class made from one.
     */
    private const array RECORD_READERS = [Model::class, JournalData::class, JournalDto::class, JournalResource::class];

    /**
     * The bases of every model, which a class that serves any kind of record takes.
     */
    private const array MODEL_BASES = [Model::class, DomainModel::class, RootModel::class, ChildModel::class];

    /**
     * The state stack's reader, which makes the states of the frames the stack itself saves.
     */
    private const array EXCEPTIONS = [KnownFrameReader::class];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'handed-model:6';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::parametersIn(
            $file->statements,
            ParsedFile::extendsType(...),
        ) as [$class, $method, $parameter, $model]) {
            if ($method->isPublic()) {
                $faults[] = "{$file->path}:{$parameter->getStartLine()}\t{$class->name}::{$method->name} takes the model {$model}";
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
        return 'Hand it the model\'s Resource, $model->asResource(), so the class cannot change the record: php tools/refactor '
            .'resource-parameters api-resources --apply';
    }

    /**
     * Each parameter of a class that others hand a record's values that takes a model, with its
     * class, its method and the model; those of a private method too when it is handed the same kind of record on.
     *
     * @param  array<Node>  $statements
     * @param  Closure(string, class-string): bool  $isBelow  whether a type stands below another
     * @return list<array{ClassLike, ClassMethod, Param, string}>
     */
    public static function parametersIn(array $statements, Closure $isBelow): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
            $taken = self::isHandedValues($class, $isBelow) ? self::modelParametersOf($class, $isBelow) : [];
            $handed = [];

            foreach ($taken as [$method, , $model]) {
                if ($method->isPublic()) {
                    $handed[$model] = true;
                }
            }

            foreach ($taken as [$method, $parameter, $model]) {
                if (isset($handed[$model])) {
                    $found[] = [$class, $method, $parameter, $model];
                }
            }
        }

        return $found;
    }

    /**
     * Each parameter of the class's methods that takes a model, with its method and the model.
     *
     * @param  ClassLike  $class
     * @param  Closure(string, class-string): bool  $isBelow
     * @return list<array{ClassMethod, Param, string}>
     */
    private static function modelParametersOf(ClassLike $class, Closure $isBelow): array
    {
        $taken = [];

        foreach ($class->getMethods() as $method) {
            foreach ($method->params as $parameter) {
                $model = self::modelOf($parameter, $isBelow);

                if ($model !== null) {
                    $taken[] = [$method, $parameter, $model];
                }
            }
        }

        return $taken;
    }

    /**
     * Whether others hand the class a record's values: no model or trait of one, no command handler, no policy, no class
     * made from a record, no part of a page and no exception.
     *
     * @param  ClassLike  $class
     * @param  Closure(string, class-string): bool  $isBelow
     * @return bool
     */
    private static function isHandedValues(ClassLike $class, Closure $isBelow): bool
    {
        $name = $class->namespacedName?->toString();

        if ($name === null || str_contains($name, '\\Http\\') || str_contains($name, '\\Policies\\') || in_array($name, self::EXCEPTIONS, true)) {
            return false;
        }

        // The methods of a trait beside the models are methods of the model itself.
        if ($class instanceof Trait_ && str_contains($name, '\\Models\\')) {
            return false;
        }

        if ($class instanceof Class_ && HandlerAssertValidator::isHandler($class)) {
            return false;
        }

        return ! array_any(self::RECORD_READERS, static fn (string $type): bool => $isBelow($name, $type));
    }

    /**
     * The model the parameter takes; none for another type and for a base of every model, which has no Resource.
     *
     * @param  Param  $parameter
     * @param  Closure(string, class-string): bool  $isBelow
     * @return string|null
     */
    private static function modelOf(Param $parameter, Closure $isBelow): string|null
    {
        if (! $parameter->type instanceof Name || $parameter->type->isSpecialClassName()) {
            return null;
        }

        $type = CodebaseTree::resolvedNameOf($parameter->type);
        $isModel = ! in_array($type, self::MODEL_BASES, true) && $isBelow($type, DomainModel::class);

        if ($isModel) {
            return $type;
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ResourceParameterWriter();
    }

    // ----------[ Tests ]----------

    /**
     * A reader that takes a model is found.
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
                        'a service that takes a model is found; a command handler, the model itself and a trait of it are kept',
                        ['tests/Fixtures/ModelChangeCaller'],
                        [
                            "tests/Fixtures/ModelChangeCaller/LampService.php:11\tLampService::dim takes the model Tests\\Fixtures\\ModelChangeCaller\\Models\\Lamp",
                        ],
                    ),
                ];
            }
        };
    }
}
