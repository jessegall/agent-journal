<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Contracts\RecordRegistry;
use App\Support\RecordReference;
use Domain\Documents\Http\Pages\Documents\Resolvers\Concerns\ResolvesShareStatus;

/**
 * Whether a record is shared publicly, apart from its text and comments; each type of record names its reference.
 *
 * @extends PageDataResolver<bool>
 */
abstract class RecordPublicShareDataResolver extends PageDataResolver
{
    use ResolvesShareStatus;

    public function __construct(private readonly RecordRegistry $records) {}

    /**
     * The record whose sharing the page shows, by its type and number.
     */
    abstract protected function reference(): RecordReference;

    protected function resolveValue(): bool
    {
        return self::isPubliclyShared($this->records->identify($this->reference()));
    }
}
