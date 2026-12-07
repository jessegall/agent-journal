<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Support\Eloquent\Enums\ChildChange;
use App\Support\Eloquent\Enums\ChildChangeCheck;
use App\Support\Eloquent\Exceptions\ChildChangedOutsideParent;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * In development and in tests, checks that a child row is made and deleted only by its parent model: the class that
 * asked for the change, past the child itself and Laravel, must declare a relation to the child. A root changes freely.
 * The changes the journal still makes otherwise are listed, one to a line, in a file that only shrinks.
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

    /**
     * The changes made outside a parent that are still allowed, by "caller creates child", read on first use.
     *
     * @var array<string, int>|null
     */
    private array|null $allowed = null;

    public function __construct(
        private readonly ChildChangeCheck $check,
        private readonly string $allowedPath,
        private readonly string $logPath,
    ) {}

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
        if ($this->check === ChildChangeCheck::Off || $child->isRoot()) {
            return;
        }

        $caller = $this->callerOf($child);

        if ($this->isParent($caller, $child) || $this->isAllowed($caller, $child, $change)) {
            return;
        }

        if ($this->check === ChildChangeCheck::Record) {
            $this->record($caller, $child, $change);

            return;
        }

        throw ChildChangedOutsideParent::by($caller, $child, $change);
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
            && Reflector::extendsType($type->get()->name(), Relation::class);
    }

    /**
     * The class of the model the relation gives.
     */
    private static function relatedOf(ReflectedMethod $relation, object $parent): string
    {
        return $relation->invokeOn($parent)->getRelated()::class;
    }

    private function isAllowed(string $caller, JournalModel $child, ChildChange $change): bool
    {
        $this->allowed ??= $this->readAllowed();

        return isset($this->allowed[self::lineOf($caller, $child, $change)]);
    }

    /**
     * @return array<string, int>
     */
    private function readAllowed(): array
    {
        $lines = is_file($this->allowedPath) ? file($this->allowedPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

        return array_flip($lines ?: []);
    }

    private function record(string $caller, JournalModel $child, ChildChange $change): void
    {
        $line = self::lineOf($caller, $child, $change);

        file_put_contents($this->logPath, "{$line}\n", FILE_APPEND | LOCK_EX);
    }

    private static function lineOf(string $caller, JournalModel $child, ChildChange $change): string
    {
        return implode(' ', [$caller, $change->value, $child::class]);
    }
}
