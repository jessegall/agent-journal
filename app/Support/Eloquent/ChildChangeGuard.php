<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Support\Eloquent\Enums\ChildChange;
use App\Support\Eloquent\Exceptions\ChildChangedOutsideParent;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Checks that a child row is made and deleted only through its parent's generated relation API; a root model, and a
 * child row that points at no parent, change freely.
 */
final class ChildChangeGuard
{
    /**
     * How far up the calls the class that asked for the change is looked for.
     */
    private const int DEPTH = 32;

    /**
     * The folder the relation API generator writes into.
     */
    private const string GENERATED = '/Models/Concerns/Api/';

    /**
     * Whether a model class declares a relation to a child class, by "parent>child".
     *
     * @var array<string, bool>
     */
    private array $parents = [];

    /**
     * The columns that point a child class at its parents, by child class.
     *
     * @var array<string, list<string>>
     */
    private array $parentKeys = [];

    public function __construct(private readonly bool $isEnabled) {}

    /**
     * @throws ChildChangedOutsideParent
     */
    public function assertCreatedByParent(JournalModel $child): void
    {
        $this->assertChangedByParent($child, ChildChange::Create);
    }

    /**
     * @throws ChildChangedOutsideParent
     */
    public function assertDeletedByParent(JournalModel $child): void
    {
        $this->assertChangedByParent($child, ChildChange::Delete);
    }

    // ----------[ Internals ]----------

    /**
     * @throws ChildChangedOutsideParent
     */
    private function assertChangedByParent(JournalModel $child, ChildChange $change): void
    {
        if (! $this->isEnabled || $child->isRoot() || $this->pointsAtNoParent($child)) {
            return;
        }

        $callSite = $this->callSiteOf($child);

        if (! str_contains($callSite, self::GENERATED)) {
            throw ChildChangedOutsideParent::by($callSite, $child, $change);
        }
    }

    /**
     * The file that called into the child: the line just above the first call that is neither the child's, this
     * guard's, the journal's base model's nor Laravel's.
     */
    private function callSiteOf(JournalModel $child): string
    {
        $calls = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, self::DEPTH);

        foreach ($calls as $index => $call) {
            $class = $call['class'] ?? '';

            if ($index > 0 && ! $this->isPassedOver($class, $child)) {
                return $calls[$index - 1]['file'] ?? '';
            }
        }

        return '';
    }

    private function isPassedOver(string $class, JournalModel $child): bool
    {
        return $class === $child::class
            || $class === self::class
            || $class === JournalModel::class
            || str_starts_with($class, 'Illuminate\\');
    }

    /**
     * Whether every column that points the child at a parent is empty, as for an audit of the sharing setup that no
     * share holds.
     */
    private function pointsAtNoParent(JournalModel $child): bool
    {
        $keys = $this->parentKeys[$child::class] ??= $this->parentKeysOf($child);

        return $keys !== [] && array_all($keys, static fn (string $key) => $child->getAttribute($key) === null);
    }

    /**
     * @return list<string>
     */
    private function parentKeysOf(JournalModel $child): array
    {
        $keys = [];

        foreach (array_filter(Reflector::of($child)->methods(), self::isRelation(...)) as $method) {
            $relation = $method->invokeOn($child);

            if ($relation instanceof BelongsTo && $this->isParent($relation->getRelated()::class, $child)) {
                $keys[] = $relation->getForeignKeyName();
            }
        }

        return $keys;
    }

    /**
     * @param  class-string<Model>  $parent
     */
    private function isParent(string $parent, JournalModel $child): bool
    {
        $key = $parent.'>'.$child::class;

        return $this->parents[$key] ??= $this->declaresRelationTo($parent, $child);
    }

    /**
     * @param  class-string<Model>  $parent
     */
    private function declaresRelationTo(string $parent, JournalModel $child): bool
    {
        $model = Reflector::of($parent)->newInstanceWithoutConstructor();
        $relations = array_filter(Reflector::of($parent)->methods(), self::isRelation(...));

        return array_any($relations, static fn (ReflectedMethod $relation) => self::relatedOf($relation, $model) === $child::class);
    }

    private static function isRelation(ReflectedMethod $method): bool
    {
        $type = $method->returnType();

        return $method->isPublicInstance()
            && $method->requiredParameterCount() === 0
            && $type->isDefined()
            && $type->get()->isNamed()
            && Reflector::extendsType($type->get()->name(), Relation::class);
    }

    /**
     * The class of the model the relation gives.
     */
    private static function relatedOf(ReflectedMethod $relation, object $parent): string
    {
        return $relation->invokeOn($parent)->getRelated()::class;
    }
}
