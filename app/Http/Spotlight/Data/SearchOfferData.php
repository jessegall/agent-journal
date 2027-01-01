<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Data;

use App\Engine\Data\JournalData;
use App\Http\Spotlight\Enums\SearchOffer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A change of the filters that would find something, offered when nothing was found.
 */
#[TypeScript]
final class SearchOfferData extends JournalData
{
    public function __construct(
        public readonly SearchOffer $type,
        public readonly int $count,
        public readonly bool $isCountCapped,
    ) {}
}
