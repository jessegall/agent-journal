<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What the model rules share: the models a parsed file declares, and the patterns of a model method that makes rows.
 */
final class ModelClassReader
{
    /**
     * The relation types a model's relation method returns; a chain from one queries the related model.
     */
    public const array RELATION_TYPES = [
        'BelongsTo',
        'BelongsToMany',
        'HasMany',
        'HasOne',
        'HasManyThrough',
        'HasOneThrough',
        'MorphTo',
        'MorphMany',
        'MorphOne',
        'MorphToMany',
        'MorphedByMany',
    ];

    /**
     * What a static model method's body does when it makes a row.
     */
    public const string ITEM_MAKES = '/(self|static)::(create|forceCreate|firstOrCreate|updateOrCreate|insert)\(|->(save|create)\(|new (self|static)\b(?!\(\)->newQuery)/';

    /**
     * What a body does when it saves one new row of its own model: builds it, itself or through a builder of its own,
     * and saves it, or creates it.
     */
    public const string ITEM_SAVES_NEW = '/(new (self|static)\b|(self|static)::\w+\()[\s\S]*->save(For)?\(|(self|static)::query\(\)->create\(/';

    /**
     * What a body does when it is no constructor of one new row: it may hand back a row that exists, writes several
     * rows or only some, or changes a row it locked first.
     */
    public const string ITEM_NOT_ONE_NEW = '/firstOr|->first\(|->sole\(|->find\(|lock|firstOrCreate|updateOrCreate|createOrFirst|\?\?|'
        .'insert(OrIgnore)?\(|foreach|->delete\(/';

    /**
     * The types of a query a method is handed.
     */
    private const array QUERY_TYPES = ['Builder', 'ModelQuery'];

    /**
     * The models the file declares.
     *
     * @param  ParsedFile  $file
     * @return list<Class_>
     */
    public static function in(ParsedFile $file): array
    {
        return array_values(
            array_filter(NodeIndex::findInstanceOf($file->statements, Class_::class), self::isModel(...)),
        );
    }

    /**
     * Whether the method only narrows a query it is handed: static, with the query first, and nothing to give back.
     */
    public static function narrowsHandedQuery(ClassMethod $method): bool
    {
        $handed = ($method->params[0] ?? null)?->type;
        $returned = $method->returnType;

        return $method->isStatic()
            && $handed instanceof Name
            && in_array($handed->getLast(), self::QUERY_TYPES, true)
            && $returned instanceof Identifier
            && $returned->toLowerString() === 'void';
    }

    /**
     * @param  Class_  $class
     * @return bool
     */
    public static function isModel(Class_ $class): bool
    {
        $name = $class->namespacedName?->toString();

        return $name !== null && ParsedFile::extendsType($name, Model::class);
    }
}
