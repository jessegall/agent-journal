<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\RefusingScope;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Exceptions\RecordSelectionRefused;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * A target's records picked out by a scope, waiting for the answer asked of them: one, optional, many or a page, read
 * under a lock when locked() asked for one. The scope filters the query the target starts with the model's own scopes.
 *
 * @template M of Model
 */
final readonly class ScopedRecordSelection
{
    /**
     * @var Closure | RecordScope<M>
     */
    private Closure|RecordScope $scope;

    /**
     * What the readers made from these records carry: the scopes and lock of the injected resolver that picked them.
     */
    private ModelResolverConfiguration $options;

    /**
     * @param  class-string<ModelResolver<mixed, M>>  $target
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     */
    public function __construct(private string $target, callable|RecordScope $scope)
    {
        $this->scope = $scope instanceof RecordScope ? $scope : $scope(...);
        $this->options = ModelResolverConfiguration::unlocked();
    }

    /**
     * Applies the scope to the query; a scope class that does not accept the query's model is refused first.
     *
     * @param  JournalBuilder<covariant Model>  $query
     * @param  callable | RecordScope<*>  $scope
     */
    public static function apply(JournalBuilder $query, callable|RecordScope $scope): void
    {
        if (! self::isRecordScope($scope)) {
            $scope($query);

            return;
        }

        $model = $query->getModel();

        if (! $scope->accepts($model)) {
            throw RecordSelectionRefused::scopeNotAccepted($model::class, $scope::class);
        }

        // @phpstan-ignore argument.type (a scope names its own model, and accepts() has just checked the query's model)
        $scope->apply($query);
    }

    /**
     * The same records, with the refusal one() throws when the scope picks out none.
     *
     * @return self<M>
     */
    public function refusing(Exception $missing): self
    {
        /**
         * @var RefusingRecordScope<M> $refusing the scope keeps the target's model, which stays M
         */
        $refusing = new RefusingRecordScope($this->scope, $missing);

        return clone ($this, ['scope' => $refusing]);
    }

    /**
     * The same records as an injected resolver's attribute asks for them.
     *
     * @return self<M>
     */
    public function withOptions(ModelResolverConfiguration $options): self
    {
        return clone ($this, ['options' => $options]);
    }

    /**
     * The same records read under a lock, for a change inside the command's transaction.
     *
     * @return self<M>
     */
    public function locked(ReadLock $mode = ReadLock::Update): self
    {
        return clone ($this, ['scope' => $this->lockedScope($mode)]);
    }

    /**
     * @return ModelResolver<M, M>
     */
    public function one(): ModelResolver
    {
        return $this->target::oneInScope($this->scope)->carrying($this->options);
    }

    /**
     * @return ModelResolver<Option<M>, M>
     */
    public function optional(): ModelResolver
    {
        return $this->target::optionalInScope($this->scope)->carrying($this->options);
    }

    /**
     * The one record the scope picks out, or the refusal given when it picks out none: optional() and getOrThrow() in
     * one call.
     *
     * @return M
     *
     * @throws Exception the refusal given, when no record fits
     */
    public function resolveOrThrow(Exception $missing): Model
    {
        $found = $this->target::optionalInScope($this->scope)->carrying($this->options)->resolve();

        return $found->getOrThrow($missing);
    }

    /**
     * @return ModelResolver<Collection<int, M>, M>
     */
    public function many(): ModelResolver
    {
        return $this->target::manyInScope($this->scope)->carrying($this->options);
    }

    /**
     * @return ModelResolver<LengthAwarePaginator<int, M>, M>
     */
    public function page(RecordPage $page): ModelResolver
    {
        return $this->target::pageInScope($page, $this->scope)->carrying($this->options);
    }

    /**
     * The scope read under a lock; a refusing scope keeps its refusal.
     *
     * @return Closure | RecordScope<M>
     */
    private function lockedScope(ReadLock $mode): Closure|RecordScope
    {
        if ($this->isRefusingScope()) {
            /**
             * @var LockedRefusingScope<M> $locked instanceof drops the scope's model, which stays M
             */
            $locked = new LockedRefusingScope($this->scope, $mode);

            return $locked;
        }

        return fn (JournalBuilder $query): mixed => $this->lockedRead($query, $mode);
    }

    /**
     * @param  JournalBuilder<M>  $query
     */
    private function lockedRead(JournalBuilder $query, ReadLock $mode): mixed
    {
        self::apply($query->locked($mode), $this->scope);

        return $query;
    }

    /**
     * @param  callable|RecordScope<*>  $scope
     *
     * @phpstan-assert-if-true RecordScope<*> $scope
     */
    private static function isRecordScope(callable|RecordScope $scope): bool
    {
        return $scope instanceof RecordScope;
    }

    /** @phpstan-assert-if-true RefusingScope<M> $this->scope */
    private function isRefusingScope(): bool
    {
        return $this->scope instanceof RefusingScope;
    }
}
