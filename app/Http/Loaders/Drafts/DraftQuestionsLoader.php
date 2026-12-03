<?php

declare(strict_types=1);

namespace App\Http\Loaders\Drafts;

use App\Http\Drafts\Data\DraftQuestionsInput;
use App\Http\Navigation\Support\DraftProducers;
use App\Messages\Data\DraftQuestionsData;

/**
 * The questions of the draft producer registered for a noun; a noun with none is unavailable. No record is read.
 */
final readonly class DraftQuestionsLoader
{
    public function __construct(private DraftProducers $producers) {}

    public function __invoke(DraftQuestionsInput $input): DraftQuestionsData
    {
        return DraftQuestionsData::from(['questions' => $this->producers->producerFor($input->noun)->questions()]);
    }
}
