<?php

declare(strict_types=1);

namespace Tools\ModelDocs;

use App\Deprecated\Models\Support\Casts\StringValueCast;
use App\Engine\Reflection\Reflector;
use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\DataCollection;

/**
 * Types each property whose cast the IDE generator reads too loosely or not at all: a cast with no column, an alias the
 * model's queries select, as a read-only property; a Spatie Data cast as its Data class or a collection of it; and an
 * array column as the type its "@column <name> <type>" line in the casts() doc comment states.
 */
final class CastPropertyType implements ModelHookInterface
{
    private const string COLLECTION_PREFIX = DataCollection::class.':';

    private const string STRING_VALUE_PREFIX = StringValueCast::class.':';

    public function run(ModelsCommand $command, Model $model): void
    {
        $columns = collect($model->getConnection()->getSchemaBuilder()->getColumns($model->getTable()));
        $nullableColumns = $columns->filter(fn (array $column) => $column['nullable'])->pluck('name');

        collect($model->getCasts())
            ->keys()
            ->diff($columns->pluck('name'))
            ->each(fn (string $alias) => $command->setProperty($alias, null, true, false));
        $command->castPropertiesType($model);

        collect($model->getCasts())
            ->filter(fn (string $cast) => $this->isDataCast($cast))
            ->map(fn (string $cast) => $this->dataType($cast))
            ->merge($this->statedColumnTypes($model))
            ->each(fn (string $type, string $column) => $command->setProperty(
                $column,
                $type,
                true,
                true,
                '',
                $nullableColumns->contains($column) && ! str_ends_with($type, '|null'),
            ));
    }

    private function isDataCast(string $cast): bool
    {
        return $this->isDataCollectionCast($cast) || $this->isStringValueCast($cast) || Reflector::find($cast)
            ->map(fn (Reflector $type) => $type->implements(BaseData::class))
            ->getOrElse(false);
    }

    /**
     * Whether the cast stores a string value class, such as DriverKey, named after the cast.
     */
    private function isStringValueCast(string $cast): bool
    {
        return str_starts_with($cast, self::STRING_VALUE_PREFIX);
    }

    private function isDataCollectionCast(string $cast): bool
    {
        return str_starts_with($cast, self::COLLECTION_PREFIX);
    }

    private function dataType(string $cast): string
    {
        if ($this->isDataCollectionCast($cast)) {
            return '\\'.DataCollection::class.'<int, \\'.substr($cast, strlen(self::COLLECTION_PREFIX)).'>';
        }

        if ($this->isStringValueCast($cast)) {
            return '\\'.substr($cast, strlen(self::STRING_VALUE_PREFIX));
        }

        return '\\'.$cast;
    }

    /**
     * The type of each array column the casts() doc comment states, keyed by column.
     *
     * @return Collection<string, string>
     */
    private function statedColumnTypes(Model $model): Collection
    {
        return Reflector::of($model)
            ->method('casts')
            ->documentationComment()
            ->map(fn (string $comment) => $this->columnTags($comment))
            ->getOrElse(collect());
    }

    /**
     * @return Collection<string, string>
     */
    private function columnTags(string $comment): Collection
    {
        $config = new ParserConfig([]);
        $expressions = new ConstExprParser($config);
        $documentationParser = new PhpDocParser($config, new TypeParser($config, $expressions), $expressions);
        $tags = $documentationParser->parse(new TokenIterator(new Lexer($config)->tokenize($comment)))->getTagsByName('@column');

        return collect($tags)
            ->map(fn (PhpDocTagNode $tag) => explode(' ', (string) $tag->value, 2))
            ->mapWithKeys(fn (array $columnAndType) => [$columnAndType[0] => $columnAndType[1]]);
    }
}
