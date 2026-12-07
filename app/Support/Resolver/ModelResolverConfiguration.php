<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Scopes\IdScope;
use Exception;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What a resolver does with the records it reads beyond its maker: keep them inside the scopes its class declares, in
 * the running entry, and read them under a lock, in its mode, or not.
 */
final readonly class ModelResolverConfiguration
{
    /**
     * @param  Option<ReadLock>  $lock
     * @param  list<Scope>  $scopes  checked against the target when they were declared
     * @param  Option<ResolverContext>  $context  the running entry the scopes take their values from; set with them
     */
    private function __construct(
        public Option $lock,
        private array $scopes,
        private Option $context,
    ) {}

    public static function unlocked(): self
    {
        return new self(None::create(), [], None::create());
    }

    public static function lockedAs(ReadLock $mode): self
    {
        return new self(Some::create($mode), [], None::create());
    }

    /**
     * The same options, keeping the records inside the scopes, with the values the running entry gives.
     *
     * @param  list<Scope>  $scopes
     */
    public function withScopes(array $scopes, ResolverContext $context): self
    {
        return new self($this->lock, $scopes, Some::create($context));
    }

    /**
     * The same options with one more scope the records must also be in.
     */
    public function withScope(Scope $scope): self
    {
        return new self($this->lock, [...$this->scopes, $scope], $this->context);
    }

    /**
     * The scope that names the refusal for finding no record, when one of them names one.
     *
     * @return Option<RefusingSourcedScope>
     */
    public function refusingScope(): Option
    {
        foreach ($this->scopes as $scope) {
            if ($scope instanceof RefusingSourcedScope) {
                return Some::create($scope);
            }
        }

        return None::create();
    }

    /**
     * The refusal the refusing scope names in the running entry.
     */
    public function missingIn(RefusingSourcedScope $scope): Exception
    {
        return $scope->missing($this->context->get());
    }

    /**
     * The id the scopes select one record by in the running entry, when one of them is an id scope.
     *
     * @return Option<string>
     */
    public function selectedId(): Option
    {
        foreach ($this->scopes as $scope) {
            if ($scope instanceof IdScope) {
                return $scope->idIn($this->context->get());
            }
        }

        return None::create();
    }

    /**
     * Narrows the query to the records every scope keeps, for the target reading it.
     *
     * @template Q of JournalBuilder<*>
     *
     * @param  Q  $query
     * @param  class-string  $target
     * @return Q
     */
    public function restrict(JournalBuilder $query, string $target): JournalBuilder
    {
        foreach ($this->scopes as $scope) {
            $scope->restrict($query, $this->context->get());
        }

        return $query;
    }
}
