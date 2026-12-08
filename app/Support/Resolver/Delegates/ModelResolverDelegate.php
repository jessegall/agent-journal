<?php

declare(strict_types=1);

namespace App\Support\Resolver\Delegates;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\RefusingScope;
use App\Support\Resolver\ModelResolver;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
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
     * Whether a read of ids skips the ids no record has instead of refusing them.
     */
    private bool $isMissingIgnored = false;

    /**
     * @param  list<string>  $ids  the ids of the records selected, as given
     * @param  Option<Closure | RecordScope<covariant Model>>  $scope  the scope that selects the records, when no id does
     */
    final private function __construct(private readonly array $ids, private readonly Option $scope) {}

    /**
     * The records of these ids, given one by one, in lists or in nested lists.
     *
     * @param  string|iterable<mixed>  ...$ids
     */
    final public static function byId(string|iterable ...$ids): static
    {
        $flatIds = Arr::flatten($ids);
        $mappedIds = array_map(strval(...), $flatIds);
        $textIds = array_values($mappedIds);

        return new static($textIds, None::create());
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

        return new static([], Some::create($kept));
    }

    /**
     * This delegate, skipping the ids no record has.
     */
    final public function ignoringMissing(): static
    {
        return clone ($this, ['isMissingIgnored' => true]);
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
        return clone ($this, ['query' => $this->selectionOf($query)]);
    }

    /**
     * The query narrowed to the records this delegate selects, with no result taken.
     *
     * @template Q of Model
     *
     * @param  JournalBuilder<Q>  $query
     * @return JournalBuilder<Q>
     */
    public function selectionOf(JournalBuilder $query): JournalBuilder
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

    /**
     * Whether the read is by id alone, with no scope.
     */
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
        if ($this->scope->isEmpty()) {
            return ($this->missing)($this->ids[0]);
        }

        $scope = $this->scope->get();

        if ($this->isRefusingScope($scope)) {
            return $scope->missing();
        }

        return ($this->missingInScope)();
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by its id, unless missing ids are ignored.
     *
     * @return Collection<int, Model>
     */
    final protected function requiredRecords(): Collection
    {
        $key = $this->query->getModel()->getQualifiedKeyName();
        $found = $this->query->reorder($key)->get()->keyBy(self::keyOf(...));

        if ($this->isMissingIgnored) {
            return $found->values()->toBase();
        }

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
        return array_map(strtolower(...), $this->ids);
    }

    private static function keyOf(Model $record): string
    {
        return (string) $record->getKey();
    }

    /**
     * @phpstan-assert-if-true RefusingScope<*> $scope
     */
    private function isRefusingScope(mixed $scope): bool
    {
        return $scope instanceof RefusingScope;
    }
}
