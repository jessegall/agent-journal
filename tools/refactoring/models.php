<?php

declare(strict_types=1);

/**
 * What the model scripts share: the PHP files under a path, and whether a parsed class is an Eloquent model.
 */

use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\DomainFileReader;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';

/** The relation types a model's relation method returns; a chain from one queries the related model. */
const RELATION_TYPES = [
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
const ROW_MAKES = '/(self|static)::(create|forceCreate|firstOrCreate|updateOrCreate|insert)\(|->(save|create)\(|new (self|static)\b/';

/**
 * What a body does when it saves one new row of its own model: builds it, itself or through a builder of its own,
 * and saves it, or creates it.
 */
const ROW_SAVES_NEW = '/(new (self|static)\b|(self|static)::\w+\()[\s\S]*->save(For)?\(|(self|static)::query\(\)->create\(/';

/**
 * What a body does when it is no constructor of one new row: it may hand back a row that exists, writes several
 * rows or only some, or changes a row it locked first.
 */
const ROW_NOT_ONE_NEW = '/firstOr|->first\(|->sole\(|->find\(|lock|firstOrCreate|updateOrCreate|createOrFirst|\?\?|'
    .'insert(OrIgnore)?\(|foreach|->delete\(/';

/**
 * @return list<string>
 */
function phpFiles(string $path): array
{
    if (is_file($path)) {
        return [$path];
    }

    $files = [];
    $iterator = DomainFileReader::filesUnder($path);

    foreach ($iterator as $file) {
        if ($file->getExtension() === 'php' && ! str_contains($file->getPathname(), '/Models/Concerns/Api/')) {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

/**
 * The models a file's tree declares.
 *
 * @param  list<Node>  $tree
 * @return list<Class_>
 */
function modelsIn(array $tree): array
{
    return array_values(array_filter(new NodeFinder()->findInstanceOf($tree, Class_::class), isModel(...)));
}

function isModel(Class_ $class): bool
{
    $name = $class->namespacedName?->toString();

    return $name !== null && class_exists($name) && is_subclass_of($name, Model::class);
}
