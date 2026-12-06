<?php

declare(strict_types=1);

namespace App\Support\Resolver\Delegates;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\RefusingScope;
use App\Support\Resolver\ModelResolver;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What a model resolver delegates its read to: the records it selects from the target's query, by id or by a scope,
 * and the result its class takes from them, which is one record, an option, a collection or a page.
 *
 * @template-covariant T
 *
 * @extends AbstractResolver<T>
 */
abstract class ModelResolverDelegate extends AbstractResolver
{
    /**
     * The target's query inside its scopes and under its lock, narrowed to the records this delegate selects.
     *
     * @var JournalBuilder<covariant Model>
     */
    private JournalBuilder $query;

    /**
     * The target's refusal of a record missing by its id.
     *
     * @var Closure(string): Exception
     */
    private Closure $missing;

    /**
     * The target's refusal of a scope that keeps no record.
     *
     * @var Closure(): Exception
     */
    private Closure $missingInScope;

    /**
     * @param  Closure(): list<string>  $ids  the ids of the records selected, as given, read when the records are
     * @param  Option<Closure | RecordScope<covariant Model>>  $scope  the scope that selects the records, when no id does
     */
    final private function __construct(private readonly Closure $ids, private readonly Option $scope) {}

    /**
     * The records of these ids.
     */
    final public static function byId(string ...$ids): static
    {
        return new static(static fn (): array => array_values($ids), None::create());
    }

    /**
     * The record of the id the closure gives when the records are read, or no record when it gives none: for an id
     * that another record holds, which is not read before this one is.
     *
     * @param  Closure(): Option<string>  $id
     */
    final public static function byIdFrom(Closure $id): static
    {
        return new static(static fn (): array => $id()->map(static fn (string $given): array => [$given])->getOrElse([]), None::create());
    }

    /**
     * The records a scope selects, such as fn (JournalBuilder $query) => $query->byName($name) or a RecordScope.
     *
     * @param  (callable(never): mixed) | RecordScope<covariant Model>  $scope
     */
    final public static function inScope(callable|RecordScope $scope): static
    {
        /**
         * @var (Closure(): mixed) | RecordScope<covariant Model> $kept
         */
        $kept = $scope instanceof RecordScope ? $scope : $scope(...);

        return new static(static fn (): array => [], Some::create($kept));
    }

    /**
     * This delegate, refusing a missing record as its target does.
     *
     * @param  Closure(string): Exception  $missing
     * @param  Closure(): Exception  $missingInScope
     */
    final public function refusingWith(Closure $missing, Closure $missingInScope): static
    {
        return clone ($this, ['missing' => $missing, 'missingInScope' => $missingInScope]);
    }

    /**
     * This delegate, reading the target's query narrowed to the records it selects.
     *
     * @template Q of Model
     *
     * @param  JournalBuilder<Q>  $query
     */
    final public function withQuery(JournalBuilder $query): static
    {
        return clone ($this, ['query' => $this->selected($query)]);
    }

    /**
     * The query narrowed to the records this delegate selects, with no result taken.
     *
     * @template Q of Model
     *
     * @param  JournalBuilder<Q>  $query
     * @return JournalBuilder<Q>
     */
    public function selected(JournalBuilder $query): JournalBuilder
    {
        if ($this->scope->isDefined()) {
            return ModelResolver::scopedQuery($query, $this->scope->get());
        }

        return $query->whereKey($this->keys());
    }

    /**
     * Whether this delegate knows its records as a narrowed query, so whether any exist can be asked without reading
     * them.
     */
    public function selectsRecords(): bool
    {
        return true;
    }

    /**
     * @return JournalBuilder<covariant Model>
     */
    final protected function query(): JournalBuilder
    {
        return $this->query;
    }

    final protected function isById(): bool
    {
        return $this->scope->isEmpty();
    }

    /**
     * The refusal of a read that finds no record: of the id, of the scope itself when it names one, or of an empty
     * scope.
     */
    final protected function missing(): Exception
    {
        $ids = ($this->ids)();

        if ($this->scope->isEmpty() && $ids !== []) {
            return ($this->missing)($ids[0]);
        }

        if ($this->scope->isEmpty()) {
            return ($this->missingInScope)();
        }

        $scope = $this->scope->get();

        return $scope instanceof RefusingScope ? $scope->missing() : ($this->missingInScope)();
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by its id.
     *
     * @return Collection<int, Model>
     */
    final protected function requiredRecords(): Collection
    {
        $key = $this->query->getModel()->getQualifiedKeyName();
        $found = $this->query->reorder($key)->get()->keyBy(self::keyOf(...));

        foreach (array_unique($this->keys()) as $id) {
            if (! $found->has($id)) {
                throw ($this->missing)($id);
            }
        }

        return $found->values()->toBase();
    }

    /**
     * The ids as the records hold them: lower-case, in their order.
     *
     * @return list<string>
     */
    private function keys(): array
    {
        return array_map(strtolower(...), ($this->ids)());
    }

    private static function keyOf(Model $record): string
    {
        return (string) $record->getKey();
    }
}
