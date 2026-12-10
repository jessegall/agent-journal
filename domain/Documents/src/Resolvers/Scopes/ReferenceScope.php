<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\RecordReference;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Exception;

/**
 * Keeps the numbered record that the text its source names refers to, by number or by id; a subclass names the
 * refusal for a reference no record has.
 */
abstract readonly class ReferenceScope implements RefusingSourcedScope
{
    use RestrictsBySourceValue;

    public function predicate(): string
    {
        return 'withReference';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $text = $this->sourceValue($context, 'string');

        if ($text->isEmpty()) {
            $query->whereKey([]);

            return;
        }

        $query->withReference(RecordReference::idOrNumber($text->get()));
    }

    public function missing(ResolverContext $context): Exception
    {
        $text = $this->sourceValue($context, 'string')->get();

        $reference = RecordReference::idOrNumber($text);

        if ($this->isNumber($reference)) {
            return $this->missingNumber($reference);
        }

        return $this->missingId($reference);
    }

    /**
     * The refusal for a number no record has.
     */
    abstract protected function missingNumber(int $number): Exception;

    /**
     * The refusal for an id no record has.
     */
    abstract protected function missingId(string $id): Exception;

    /** @phpstan-assert-if-true int $reference */
    private function isNumber(int|string $reference): bool
    {
        return is_int($reference);
    }
}
