<?php

declare(strict_types=1);

namespace Tools\ModelDocs;

use App\Engine\Data\DataCollection;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * Types the model properties the IDE generator reads too loosely: Option and Data collection columns, count aliases
 * the casts name, accessors by their Attribute doc, and columns a "@column <name> <type>" line in casts() states.
 */
final class ModelPropertyTypeHook implements ModelHookInterface
{
    private const string COLLECTION_PREFIX = DataCollection::class.':';

    /**
     * The start of a cast to a clearable Option of a class or of one of Laravel's casts, which follows.
     */
    private const string CLEARABLE_PREFIX = ClearableOption::class.':';

    /**
     * The builtin types of the casts a count alias may carry.
     */
    private const array ALIAS_TYPES = [
        'int' => 'int',
        'integer' => 'int',
        'bool' => 'bool',
        'boolean' => 'bool',
        'float' => 'float',
        'string' => 'string',
    ];

    /**
     * The class each of Laravel's casts to a moment gives.
     */
    private const array MOMENT_TYPES = [
        'date' => Carbon::class,
        'datetime' => Carbon::class,
        'immutable_date' => CarbonImmutable::class,
        'immutable_datetime' => CarbonImmutable::class,
    ];

    /**
     * The column types that read as an int.
     */
    private const string INTEGER_COLUMN = '/^(int|integer|bigint|smallint|tinyint)/';

    private const string ACCESSOR_TYPE = '/@return\s+Attribute<(.+),\s*[^,>]+>/';

    /**
     * The column tag, with a type that goes on behind a comma or a colon, such as array{name: string, size: int}.
     */
    private const string COLUMN_TAG = '/@column\s+(\S+)\s+(\S+(?:(?<=[,:]) \S+)*)/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(ModelsCommand $command, Model $model): void
    {
        $columns = $this->columnTypesOf($model);

        foreach ($model->getCasts() as $name => $cast) {
            $this->typeCast($command, $name, $cast, $columns);
        }

        $type = Reflector::of($model);

        foreach ($type->methods() as $method) {
            $this->typeAccessor($command, $method);
        }

        foreach (self::castsCommentOf($type) as $comment) {
            preg_match_all(self::COLUMN_TAG, $comment, $tags, PREG_SET_ORDER);

            foreach ($tags as [, $column, $columnType]) {
                $command->setProperty($column, $columnType, true, true);
            }
        }
    }

    /**
     * The doc comment of the model's casts(); none for a model without one or without a comment on it.
     *
     * @param  Reflector  $type
     * @return Option<string>
     */
    private static function castsCommentOf(Reflector $type): Option
    {
        if ($type->hasMethod('casts')) {
            return $type->method('casts')->documentationComment();
        }

        return new None();
    }

    /**
     * Each column of the model's table with the type its values read as.
     *
     * @param  Model  $model
     * @return array<string, string>
     */
    private function columnTypesOf(Model $model): array
    {
        $types = [];

        foreach ($model->getConnection()->getSchemaBuilder()->getColumns($model->getTable()) as $column) {
            $isInteger = preg_match(self::INTEGER_COLUMN, (string) $column['type_name']) === 1;

            $types[$column['name']] = $isInteger ? 'int' : 'string';
        }

        return $types;
    }

    /**
     * Types the cast's property when the generator reads it too loosely.
     *
     * @param  ModelsCommand  $command
     * @param  string  $name
     * @param  string  $cast
     * @param  array<string, string>  $columns
     */
    private function typeCast(ModelsCommand $command, string $name, string $cast, array $columns): void
    {
        if (! isset($columns[$name])) {
            $command->setProperty($name, self::ALIAS_TYPES[$cast] ?? 'mixed', true, false);

            return;
        }

        if ($cast === ClearableOption::class) {
            $command->setProperty($name, '\\'.ClearableOption::class."<{$columns[$name]}>", true, true);
        }

        if (str_starts_with($cast, self::CLEARABLE_PREFIX)) {
            $held = self::heldTypeOf(substr($cast, strlen(self::CLEARABLE_PREFIX)));

            $command->setProperty($name, '\\'.ClearableOption::class."<{$held}>", true, true);
        }

        if (str_starts_with($cast, self::COLLECTION_PREFIX)) {
            $dataClass = substr($cast, strlen(self::COLLECTION_PREFIX));

            $command->setProperty($name, '\\'.DataCollection::class."<int, \\{$dataClass}>", true, true);
        }
    }

    /**
     * The type a clearable Option holds: what Laravel's cast gives, or the class that follows the colon.
     */
    private static function heldTypeOf(string $held): string
    {
        $cast = Str::before($held, ':');

        if (isset(self::MOMENT_TYPES[$cast])) {
            return '\\'.self::MOMENT_TYPES[$cast];
        }

        return self::ALIAS_TYPES[$cast] ?? "\\{$held}";
    }

    /**
     * Types an accessor's property as the value its Attribute doc states.
     */
    private function typeAccessor(ModelsCommand $command, ReflectedMethod $method): void
    {
        $isAccessor = $method->returnType()->filter(self::isAttribute(...))->isDefined();

        if (! $isAccessor) {
            return;
        }

        foreach ($method->documentationComment() as $comment) {
            if (preg_match(self::ACCESSOR_TYPE, $comment, $match) === 1) {
                $command->setProperty(Str::snake($method->name()), $match[1], true, null);
            }
        }
    }

    /**
     * Whether the declared type is Eloquent's Attribute.
     */
    private static function isAttribute(DeclaredType $type): bool
    {
        return $type->isNamedAs(Attribute::class);
    }
}
