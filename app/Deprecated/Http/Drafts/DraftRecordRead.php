<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Drafts;

use App\Deprecated\Http\Drafts\Data\DraftRepliesInput;
use App\Deprecated\Http\Navigation\Support\DraftBuilderRegistry;
use App\Deprecated\Http\Pages\Data\DraftedRecordData;

/**
 * Runs the draft producer registered for a noun on the caller's own answers and returns the fields it drafted; it
 * reads no record and saves nothing.
 *
 * @deprecated
 */
final readonly class DraftRecordRead
{
    public function __construct(private DraftBuilderRegistry $builders) {}

    public function of(DraftRepliesInput $input): DraftedRecordData
    {
        return $this->builders->builderFor($input->noun)->draft($input->replies);
    }
}
