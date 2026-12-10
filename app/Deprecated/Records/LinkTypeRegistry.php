<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\Exceptions\UnknownLinkType;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The stable names links store for models, such as tasks.task, instead of their class names: the morph map MorphAliasMap
 * works out. Links are written only with names the map holds.
 *
 * @deprecated
 */
final readonly class LinkTypeRegistry
{
    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * Refuses a link name no owner registered, for a link written without loading its record.
     *
     * @throws UnknownLinkType
     */
    public function requireRegistered(string $alias): void
    {
        $this->modelFor($alias);
    }

    /**
     * The model a registered link name stands for.
     *
     * @return class-string<JournalModel>
     *
     * @throws UnknownLinkType when no journal model goes by the alias
     */
    public function modelFor(string $alias): string
    {
        $class = Relation::getMorphedModel($alias) ?? throw UnknownLinkType::forAlias($alias);
        $model = $this->reflectors->make($class);

        if (! $model->isSubclassOf(JournalModel::class)) {
            throw UnknownLinkType::forAlias($alias);
        }

        return $model->name();
    }
}
