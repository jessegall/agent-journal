<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\RefusingScope;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Exceptions\RecordSelectionRefused;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject's records picked out by a scope, waiting for the answer asked of them: one, optional, many or a page, read
 * under a lock when locked() asked for one. The scope filters the query the subject starts with the model's own scopes.
 *
 * @template M of Model
 * @template RecordResult
 * @template OptionResult
 * @template CollectionResult
 * @template PaginatorResult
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
    private ReadRestriction $options;

    /**
     * @param  class-string<SubjectResolver<M>>  $subject
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     */
    public function __construct(private string $subject, callable|RecordScope $scope)
    {
        $this->scope = $scope instanceof RecordScope ? $scope : $scope(...);
        $this->options = ReadRestriction::unlocked();
    }

    /**
     * Applies the scope to the query; a scope class that does not accept the query's model is refused first.
     *
     * @param  JournalBuilder<covariant Model>  $query
     * @param  callable | RecordScope<*>  $scope
     */
    public static function apply(JournalBuilder $query, callable|RecordScope $scope): void
    {
        if (! $scope instanceof RecordScope) {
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
     * @return self<M, RecordResult, OptionResult, CollectionResult, PaginatorResult>
     */
    public function refusing(Exception $missing): self
    {
        /**
         * @var RefusingRecordScope<M> $refusing the scope keeps the subject's model, which stays M
         */
        $refusing = new RefusingRecordScope($this->scope, $missing);

        return clone ($this, ['scope' => $refusing]);
    }

    /**
     * The same records as an injected resolver's attribute asks for them.
     *
     * @return self<M, RecordResult, OptionResult, CollectionResult, PaginatorResult>
     */
    public function withOptions(ReadRestriction $options): self
    {
        return clone ($this, ['options' => $options]);
    }

    /**
     * The same records read under a lock, for a change inside the command's transaction.
     *
     * @return self<M, RecordResult, OptionResult, CollectionResult, PaginatorResult>
     */
    public function locked(ReadLock $mode = ReadLock::Update): self
    {
        return clone ($this, ['scope' => $this->lockedScope($mode)]);
    }

    /**
     * @return RecordResult
     */
    public function one(): mixed
    {
        // @phpstan-ignore return.type (the subject's own method answers its own resolver type)
        return $this->subject::oneInScope($this->scope)->carrying($this->options);
    }

    /**
     * @return OptionResult
     */
    public function optional(): mixed
    {
        // @phpstan-ignore return.type (the subject's own method answers its own resolver type)
        return $this->subject::optionalInScope($this->scope)->carrying($this->options);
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
        $found = $this->subject::optionalInScope($this->scope)->carrying($this->options)->resolve();

        return $found->getOrThrow($missing);
    }

    /**
     * @return CollectionResult
     */
    public function many(): mixed
    {
        // @phpstan-ignore return.type (the subject's own method answers its own resolver type)
        return $this->subject::manyInScope($this->scope)->carrying($this->options);
    }

    /**
     * @return PaginatorResult
     */
    public function page(RecordPage $page): mixed
    {
        // @phpstan-ignore return.type (the subject's own method answers its own resolver type)
        return $this->subject::pageInScope($page, $this->scope)->carrying($this->options);
    }

    /**
     * The scope read under a lock; a refusing scope keeps its refusal.
     *
     * @return Closure | RecordScope<M>
     */
    private function lockedScope(ReadLock $mode): Closure|RecordScope
    {
        if ($this->scope instanceof RefusingScope) {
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
}
