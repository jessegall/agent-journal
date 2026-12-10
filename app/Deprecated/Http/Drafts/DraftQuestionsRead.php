<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Drafts;

use App\Deprecated\Http\Drafts\Data\DraftQuestionsInput;
use App\Deprecated\Http\Navigation\Support\DraftBuilderRegistry;
use App\Messages\Data\DraftQuestionsData;

/**
 * The questions of the draft producer registered for a noun; a noun with none is unavailable. No record is read.
 *
 * @deprecated
 */
final readonly class DraftQuestionsRead
{
    public function __construct(private DraftBuilderRegistry $builders) {}

    public function of(DraftQuestionsInput $input): DraftQuestionsData
    {
        return DraftQuestionsData::from(['questions' => $this->builders->builderFor($input->noun)->questions()]);
    }
}
