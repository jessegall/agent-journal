<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Resolvers\Scopes\ScriptEditorResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The script editor records a caller may read: every method reads within them. The standard makers stand on
 * ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptEditor>
 */
class ScriptEditorResolver extends ModelResolver
{
    use ScriptEditorResolverScopes;

    /**
     * @return class-string<ScriptEditor>
     */
    public static function modelClass(): string
    {
        return ScriptEditor::class;
    }

    /**
     * The script editor of the id; a missing one is refused by name.
     *
     * @return ScriptEditorResolver<ScriptEditor>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The script editor of the id, or none.
     *
     * @return ScriptEditorResolver<Option<ScriptEditor>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every script editor of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ScriptEditorResolver<Collection<int, ScriptEditor>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
