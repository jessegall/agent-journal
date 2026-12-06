<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Enums\ReadLock;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What a resolver does with the records it reads beyond its maker: keep them inside the scopes its class declares, in
 * the running entry, and read them under a lock, in its mode, or not.
 */
final readonly class ReadRestriction
{
    /**
     * @param  Option<ReadLock>  $lock
     * @param  list<Scope>  $scopes  checked against the subject when they were declared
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
     * Narrows the query to the records every scope keeps, for the subject reading it.
     *
     * @template Q of JournalBuilder<*>
     *
     * @param  Q  $query
     * @param  class-string  $subject
     * @return Q
     */
    public function restrict(JournalBuilder $query, string $subject): JournalBuilder
    {
        foreach ($this->scopes as $scope) {
            $scope->restrict($query, $this->context->get());
        }

        return $query;
    }
}
