<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Skills;

use App\Deprecated\Skills\Contracts\SkillConditionEvaluator;
use App\Deprecated\Skills\Dtos\ConditionResult;
use App\Deprecated\Skills\Data\SkillRecipient;
use Spatie\LaravelData\Data;
use Tests\Fixtures\Modules\Notes\Models\Note;

/**
 * notes.has-notes: matches an agent that has written at least the given number of notes, read from the module's own
 * notes.
 */
final readonly class HasNotesCondition implements SkillConditionEvaluator
{
    /**
     * @param  HasNoteParameter  $parameters
     */
    public function evaluate(SkillRecipient $recipient, Data $parameters): ConditionResult
    {
        $written = Note::query()->ownedBy($recipient->actor)->count();

        return $written >= $parameters->atLeast
            ? ConditionResult::match('notes-written')
            : ConditionResult::noMatch('too-few-notes');
    }
}
