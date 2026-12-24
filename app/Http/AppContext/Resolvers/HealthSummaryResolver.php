<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Options\Option;
use App\Http\Data\Health\HealthSummaryData;
use App\Http\Health\HealthSummaryReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\OwnerCheck;
use Override;

/**
 * The journal's health for the frame of every page; none for a user who does not own the journal.
 *
 * @implements PageResolver<Option<HealthSummaryData>>
 */
final readonly class HealthSummaryResolver implements PageResolver
{
    public function __construct(private HealthSummaryReader $health, private OwnerCheck $owner) {}

    /**
     * The summary for an owner.
     *
     * @return Option<HealthSummaryData>
     */
    #[Override]
    public function resolve(): Option
    {
        return Option::when($this->owner->passes(), $this->health->read(...));
    }
}
