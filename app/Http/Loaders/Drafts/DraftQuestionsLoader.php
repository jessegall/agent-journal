<?php

declare(strict_types=1);

namespace App\Http\Loaders\Drafts;

use App\Http\Drafts\Data\DraftQuestionsInput;
use App\Http\Navigation\Support\DraftBuilderRegistry;
use App\Messages\Data\DraftQuestionsData;

/**
 * The questions of the draft producer registered for a noun; a noun with none is unavailable. No record is read.
 */
final readonly class DraftQuestionsLoader
{
    public function __construct(private DraftBuilderRegistry $builders) {}

    public function __invoke(DraftQuestionsInput $input): DraftQuestionsData
    {
        return DraftQuestionsData::from(['questions' => $this->builders->builderFor($input->noun)->questions()]);
    }
}
