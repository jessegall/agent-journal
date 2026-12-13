<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The changed files of every checkout that works in a project now.
 */
#[TypeScript]
final class ProjectChangesData extends JournalData
{
    /**
     * @param  list<CheckoutChangesData>  $checkouts
     */
    public function __construct(
        #[DataCollectionOf(CheckoutChangesData::class)]
        public readonly array $checkouts,
    ) {}
}
