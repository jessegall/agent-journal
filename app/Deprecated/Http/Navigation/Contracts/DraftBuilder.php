<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

use App\Deprecated\Http\Pages\Data\DraftedRecordData;
use App\Messages\Data\DraftQuestionData;

/**
 * The drafting of one noun's record from a few answers, such as a task or a plan: its questions with suggested
 * answers, and the editable fields and drafting agent it makes from the answers. It saves nothing.
 *
 * @deprecated
 */
interface DraftBuilder
{
    /**
     * @return list<DraftQuestionData>
     */
    public function questions(): array;

    /**
     * @param  list<string>  $replies  one answer to each question, in order
     */
    public function draft(array $replies): DraftedRecordData;
}
