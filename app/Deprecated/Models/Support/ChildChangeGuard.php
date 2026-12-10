<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support;

use App\Deprecated\Models\Support\Enums\ChildChange;
use App\Deprecated\Models\Support\Exceptions\ChildChangedOutsideParent;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use LogicException;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\JournalBuilder;

/**
 * Checks that a child row is made and deleted only through its parent's generated relation API; a root model, and a
 * child row that points at no parent, change freely.
 *
 * @deprecated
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

    /** Saves an attached child through the registered parent relationship. */
    public function createThroughRegisteredRelation(JournalModel $parent, string $name, JournalModel $child): void
    {
        $resolve = $parent->relationResolver($parent::class, $name);
        $relation = $resolve?->__invoke($parent);

        if ($this->hasDifferentRelationTarget($relation, $child)) {
            throw new LogicException("{$name} is not a registered child relationship of this record.");
        }

        if ($relation->save($child) === false) {
            throw new LogicException("The child of {$name} could not be saved.");
        }
    }

    /**
     * Only the parent may write through a child model's query.
     *
     * @throws ChildChangedOutsideParent
     */
    public function assertQueryWrittenByParent(JournalModel $child, ChildChange $change): void
    {
        if (! $this->isEnabledForChild($child)) {
            return;
        }

        $this->assertCalledByParent($child, $change);
    }

    private function isEnabledForChild(JournalModel $child): bool
    {
        return $this->isEnabled && ! $child->isRoot();
    }

    // ----------[ Internals ]----------

    /**
     * @throws ChildChangedOutsideParent
     */
    private function assertChangedByParent(JournalModel $child, ChildChange $change): void
    {
        if ($this->shouldSkipChildValidation($child)) {
            return;
        }

        $this->assertCalledByParent($child, $change);
    }

    /**
     * @throws ChildChangedOutsideParent
     */
    private function assertCalledByParent(JournalModel $child, ChildChange $change): void
    {
        $callSite = $this->callSiteOf($child);

        if ($callSite->filter(self::isParentApi(...))->isEmpty()) {
            throw ChildChangedOutsideParent::by($callSite, $child, $change);
        }
    }

    private static function isParentApi(string $file): bool
    {
        return $file === self::class || str_contains($file, self::GENERATED);
    }

    /**
     * The file that called into the child: where the first call that is neither the child's, this guard's, the
     * journal's base model's nor Laravel's was made from; none for a call PHP made itself.
     *
     * @return Option<string>
     */
    private function callSiteOf(JournalModel $child): Option
    {
        $previous = [];

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, self::DEPTH) as $call) {
            if ($this->isRegisteredRelationCreation($call)) {
                return Some::create(self::class);
            }

            $isCaller = isset($call['class']) && ! $this->isPassedOver($call['class'], $child);

            if ($isCaller) {
                return Option::fromValue($previous['file'] ?? null);
            }

            $previous = $call;
        }

        return None::create();
    }

    private function isPassedOver(string $class, JournalModel $child): bool
    {
        return $class === $child::class
            || $class === self::class
            || $class === JournalModel::class
            || $class === JournalBuilder::class
            || str_starts_with($class, 'Illuminate\\');
    }

    /**
     * Whether every column that points the child at a parent is empty, as for an audit of the sharing setup that no
     * share holds.
     */
    private function pointsAtNoParent(JournalModel $child): bool
    {
        $keys = $this->parentKeys[$child::class] ??= $this->parentKeysOf($child);
        $filled = array_filter($keys, $child->getAttribute(...));

        return $keys !== [] && $filled === [];
    }

    /**
     * @return list<string>
     */
    private function parentKeysOf(JournalModel $child): array
    {
        $keys = [];

        foreach (array_filter(Reflector::of($child)->methods(), self::isRelation(...)) as $method) {
            $relation = $method->invokeOn($child);

            if ($this->hasRegisteredParent($relation, $child)) {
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
        $reflected = Reflector::of($parent);
        $model = $reflected->newInstanceWithoutConstructor();
        $relations = array_filter($reflected->methods(), self::isRelation(...));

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

    /** @phpstan-assert-if-false =\Illuminate\Database\Eloquent\Relations\HasMany<*, *> $relation */
    private function hasDifferentRelationTarget(mixed $relation, JournalModel $child): bool
    {
        return ! $relation instanceof HasMany || $relation->getRelated()::class !== $child::class;
    }

    private function shouldSkipChildValidation(JournalModel $child): bool
    {
        return ! $this->isEnabled || $child->isRoot() || $this->pointsAtNoParent($child);
    }

    /** @param array{class?: class-string, function: string} $call */
    private function isRegisteredRelationCreation(array $call): bool
    {
        return ($call['class'] ?? null) === self::class && $call['function'] === 'createThroughRegisteredRelation';
    }

    /** @phpstan-assert-if-true =\Illuminate\Database\Eloquent\Relations\BelongsTo<*, *> $relation */
    private function hasRegisteredParent(mixed $relation, JournalModel $child): bool
    {
        return $relation instanceof BelongsTo && $this->isParent($relation->getRelated()::class, $child);
    }
}
