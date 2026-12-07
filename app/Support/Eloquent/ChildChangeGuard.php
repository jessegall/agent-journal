<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Support\Eloquent\Enums\ChildChange;
use App\Support\Eloquent\Exceptions\ChildChangedOutsideParent;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Checks that a child row is made and deleted only by its parent model; a root model changes freely.
 */
final class ChildChangeGuard
{
    /**
     * How far up the calls the class that asked for the change is looked for.
     */
    private const int DEPTH = 32;

    /**
     * Whether a model class is a parent of a child class, by "parent>child".
     *
     * @var array<string, bool>
     */
    private array $parents = [];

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
        if (! $this->isEnabled || $child->isRoot()) {
            return;
        }

        $caller = $this->callerOf($child);

        if (! $this->isParent($caller, $child)) {
            throw ChildChangedOutsideParent::by($caller, $child, $change);
        }
    }

    /**
     * The first class up the calls that is neither the child, this guard, the journal's base model nor Laravel.
     */
    private function callerOf(JournalModel $child): string
    {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, self::DEPTH) as $call) {
            $class = $call['class'] ?? '';

            if ($class !== '' && ! $this->isPassedOver($class, $child)) {
                return $class;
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

    private function isParent(string $caller, JournalModel $child): bool
    {
        $key = $caller.'>'.$child::class;

        return $this->parents[$key] ??= $this->declaresRelationTo($caller, $child);
    }

    private function declaresRelationTo(string $caller, JournalModel $child): bool
    {
        if (! Reflector::extendsType($caller, Model::class)) {
            return false;
        }

        $parent = Reflector::of($caller)->newInstanceWithoutConstructor();
        $relations = array_filter(Reflector::of($caller)->methods(), self::isRelation(...));

        return array_any($relations, static fn (ReflectedMethod $relation) => self::relatedOf($relation, $parent) === $child::class);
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
