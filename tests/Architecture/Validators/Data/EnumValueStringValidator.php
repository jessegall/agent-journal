<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Bus\Contracts\BusMessage;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use UnitEnum;

/**
 * An event or command that carries as a string a value its module's models cast to an enum, such as a status, instead
 * of the enum. Each fault is "path:line<TAB>Class carries name as a string".
 *
 * @phpstan-type Fact array{
 *     type: 'column'|'field',
 *     module: string,
 *     name: string,
 *     location: string,
 *     class: string,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class EnumValueStringValidator extends CodeValidator
{
    /**
     * The module folders.
     */
    private const array MODULE_FOLDERS = ['Models', 'Events', 'Commands'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'enum-value-strings:2';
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
            $module = self::moduleOf($name);

            if ($module === '') {
                continue;
            }

            if (ParsedFile::extendsType($name, Model::class)) {
                foreach (self::enumColumnsOf($class) as $column) {
                    $facts[] = self::fact('column', $module, $column);
                }
            }

            if (ParsedFile::extendsType($name, BusMessage::class)) {
                foreach (self::stringFieldsOf($class) as $field => $line) {
                    $facts[] = self::fact('field', $module, $field, "{$relative}:{$line}", $name);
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
        $columns = [];
        $fields = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] === 'column') {
                $columns[$fact['module']][] = $fact['name'];
            } else {
                $fields[] = $fact;
            }
        }

        $faults = [];

        foreach ($fields as $field) {
            foreach ($columns[$field['module']] ?? [] as $column) {
                if (self::namesColumn($field['name'], $column)) {
                    $faults[] = "{$field['location']}\t{$field['class']} carries {$field['name']} as a string";
                }
            }
        }

        $unique = array_values(array_unique($faults));

        sort($unique);

        return $unique;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Carry the enum the model casts this value to, never its string.';
    }

    /**
     * The namespace above a class's Models, Events or Commands folder, which its models, events and commands share;
     * empty for a class in none of them.
     */
    private static function moduleOf(string $class): string
    {
        $segments = explode('\\', $class);

        foreach ($segments as $index => $segment) {
            if (in_array($segment, self::MODULE_FOLDERS, true)) {
                return implode('\\', array_slice($segments, 0, $index));
            }
        }

        return '';
    }

    /**
     * The columns, written in camel case, that the model casts to an enum.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function enumColumnsOf(Class_ $class): array
    {
        $columns = [];

        foreach (NodeIndex::findInstanceOf($class, Array_::class) as $array) {
            foreach ($array->items as $item) {
                $isEnumCast = $item->key instanceof String_ && self::isEnumClass($item->value);

                if ($isEnumCast) {
                    $columns[] = lcfirst(str_replace('_', '', ucwords($item->key->value, '_')));
                }
            }
        }

        return $columns;
    }

    /**
     * Whether the value is X::class of an enum.
     */
    private static function isEnumClass(mixed $value): bool
    {
        $isClassName = $value instanceof ClassConstFetch && $value->name instanceof Identifier && $value->name->toString() === 'class';

        if (! $isClassName || ! $value->class instanceof Name) {
            return false;
        }

        $class = DomainDependencyReader::fullNameOf($value->class);

        return ParsedFile::isLoadable($class) && ParsedFile::matchesType($class, UnitEnum::class);
    }

    /**
     * The class's properties and promoted constructor values typed string, by name with their line.
     *
     * @param  Class_  $class
     * @return array<string, int>
     */
    private static function stringFieldsOf(Class_ $class): array
    {
        $fields = [];

        foreach ($class->getProperties() as $property) {
            if ($property->type instanceof Identifier && $property->type->toString() === 'string') {
                $fields[$property->props[0]->name->toString()] = $property->getStartLine();
            }
        }

        $constructor = $class->getMethod('__construct');
        $parameters = $constructor === null ? [] : $constructor->params;

        foreach ($parameters as $parameter) {
            $isPromotedString = $parameter->flags !== 0 && $parameter->type instanceof Identifier && $parameter->type->toString() === 'string';

            if ($isPromotedString && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $fields[$parameter->var->name] = $parameter->getStartLine();
            }
        }

        return $fields;
    }

    /**
     * Whether the field holds the column's value: the column's own name, or a name that ends in it (previousStatus).
     */
    private static function namesColumn(string $field, string $column): bool
    {
        return $field === $column || str_ends_with($field, ucfirst($column));
    }

    /**
     * @param  'column'|'field'  $type
     * @param  string  $module
     * @param  string  $name
     * @param  string  $location
     * @param  string  $class
     * @return Fact
     */
    private static function fact(string $type, string $module, string $name, string $location = '', string $class = ''): array
    {
        return [
            'type' => $type,
            'module' => $module,
            'name' => $name,
            'location' => $location,
            'class' => $class,
        ];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                        'an event carrying its model\'s enum values as strings is found; one carrying the enum, and a command of another module, are kept',
                        ['tests/Fixtures/EnumValueStringValidator'],
                        [
                            "tests/Fixtures/EnumValueStringValidator/Events/MoonUpdated.php:11\tTests\\Fixtures\\EnumValueStringValidator\\Events\\MoonUpdated carries phase as a string",
                            "tests/Fixtures/EnumValueStringValidator/Events/MoonUpdated.php:11\tTests\\Fixtures\\EnumValueStringValidator\\Events\\MoonUpdated carries previousPhase as a string",
                        ],
                    ),
                ];
            }
        };
    }
}
