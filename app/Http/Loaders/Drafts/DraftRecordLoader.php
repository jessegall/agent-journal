<?php

declare(strict_types=1);

namespace App\Http\Loaders\Drafts;

use App\Http\Drafts\Data\DraftRepliesInput;
use App\Http\Navigation\Support\DraftBuilderRegistry;
use App\Http\Pages\Data\DraftedRecordData;

/**
 * Runs the draft producer registered for a noun on the caller's own answers and returns the fields it drafted; it
 * reads no record and saves nothing.
 */
final readonly class DraftRecordLoader
{
    public function __construct(private DraftBuilderRegistry $builders) {}

    public function __invoke(DraftRepliesInput $input): DraftedRecordData
    {
        return $this->builders->builderFor($input->noun)->draft($input->replies);
    }
}
