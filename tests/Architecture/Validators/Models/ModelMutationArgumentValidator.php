<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Architecture\Support\IdParameterReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model's method that changes it takes the records it works on and the change's Data, never an id of a record, by name
 * or by what it does with it, and no loose value beside a Data, which belongs in it. Each fault is "path:line<TAB>Class::method takes what".
 *
 * @phpstan-type Fact array{
 *     type: string,
 *     name: string,
 *     text: string,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class ModelMutationArgumentValidator extends CodeValidator
{
    /**
     * The calls that change the record they are made on.
     */
    private const array CHANGE_CALLS = [
        'save',
        'delete',
        'raise',
        'fillFromData',
        'changeState',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-mutation-arguments:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if ($name === '' || ! ParsedFile::extendsType($name, Model::class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if (self::isMutation($method)) {
                    $facts = [
                        ...$facts,
                        ...self::factsOf($class, $method, $relative),
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = array_column(array_merge([], ...array_values($facts)), 'text');

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A method that changes a model takes the model it works on, an Option of it when it may be missing, and the change\'s Data, never an id.';
    }

    /**
     * Whether the method changes the model: public, not static, and saving, deleting or raising an event.
     */
    private static function isMutation(ClassMethod $method): bool
    {
        if ($method->isStatic() || ! $method->isPublic() || $method->name->toString() === '__construct') {
            return false;
        }

        return NodeIndex::findFirst($method->stmts ?? [], self::changesRecord(...)) !== null;
    }

    /**
     * Whether the node changes the record: it saves, deletes, raises an event, fills it from a Data or changes its state,
     * or sets one of its columns.
     */
    private static function changesRecord(Node $node): bool
    {
        $isChangeCall = $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::CHANGE_CALLS, true);

        return $isChangeCall || self::setsModelColumn($node);
    }

    /**
     * Whether the node assigns a value to a column of the model itself.
     */
    private static function setsModelColumn(Node $node): bool
    {
        return $node instanceof Node\Expr\Assign
            && $node->var instanceof Node\Expr\PropertyFetch
            && $node->var->var instanceof Variable
            && $node->var->var->name === 'this';
    }

    /**
     * What the method may take wrongly: each id with the name of what it names, and a loose value beside its Data.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function factsOf(Class_ $class, ClassMethod $method, string $relative): array
    {
        $prefix = ($class->name?->toString() ?? '').'::'.$method->name->toString();
        $ids = IdParameterReader::idsOf($method);
        $facts = [];

        foreach ($method->params as $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
            $location = "{$relative}:{$parameter->getStartLine()}";

            if (isset($ids[$name])) {
                $facts[] = self::fact('id', $name, "{$location}\t{$prefix} takes {$ids[$name]}");
            } elseif (self::isLooseValue($parameter) && self::takesData($method)) {
                $facts[] = self::fact('order', $name, "{$location}\t{$prefix} takes the loose value {$name} beside its Data");
            }
        }

        return $facts;
    }

    /**
     * Whether one of the method's parameters is the Data of the change.
     */
    private static function takesData(ClassMethod $method): bool
    {
        foreach ($method->params as $parameter) {
            if (str_ends_with(self::typeOf($parameter), 'Data')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the parameter is a loose value: no record, no list of them, no Option and no Data or Dto.
     */
    private static function isLooseValue(Param $parameter): bool
    {
        $type = $parameter->type;

        if ($type instanceof Identifier) {
            return ! in_array($type->toLowerString(), ['array', 'iterable'], true);
        }

        if (! $type instanceof Name) {
            return false;
        }

        $class = DomainDependencyReader::fullNameOf($type);

        if (! ParsedFile::isLoadable($class)) {
            return false;
        }

        $isRecord = ParsedFile::matchesType($class, Model::class)
            || ParsedFile::matchesType($class, Actor::class)
            || ParsedFile::matchesType($class, RecordReference::class)
            || ParsedFile::matchesType($class, JournalResource::class);

        $isWrapper = ParsedFile::matchesType($class, Option::class)
            || ParsedFile::matchesType($class, JournalData::class)
            || ParsedFile::matchesType($class, JournalDto::class);

        return ! $isRecord && ! $isWrapper;
    }

    /**
     * @param  string  $type  id or order
     * @param  string  $name
     * @param  string  $text
     * @return Fact
     */
    private static function fact(string $type, string $name, string $text): array
    {
        return [
            'type' => $type,
            'name' => $name,
            'text' => $text,
        ];
    }

    /**
     * The short name of the parameter's type; empty when it has none or several.
     */
    private static function typeOf(Param $parameter): string
    {
        $type = $parameter->type;

        if ($type instanceof Identifier) {
            return $type->toString();
        }

        if ($type instanceof Name) {
            return $type->getLast();
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A change taking an id or a loose value beside its Data is found.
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
                        'a change taking an id, by name or as an Option it writes into an id column, or a loose value beside '
                            .'its Data, is found; a model, a loose value alone and a read are kept',
                        [
                            'tests/Fixtures/ModelMutationArgumentValidator',
                        ],
                        [
                            "tests/Fixtures/ModelMutationArgumentValidator/Lamp.php:12\tLamp::moveTo takes the id roomId",
                            "tests/Fixtures/ModelMutationArgumentValidator/Lamp.php:22\tLamp::rename takes the loose value label beside its Data",
                            "tests/Fixtures/ModelMutationArgumentValidator/Lamp.php:40\tLamp::hang takes hook as hook_id",
                        ],
                    ),
                ];
            }
        };
    }
}
