<?php

declare(strict_types=1);

namespace Domain\Sequences\Support;

use App\Deprecated\Http\Drafts\DraftReply;
use App\Deprecated\Http\Navigation\Contracts\DraftBuilder;
use App\Deprecated\Http\Pages\Data\DraftedRecordData;
use App\Messages\Data\DraftQuestionData;
use Domain\Sequences\Data\SequenceStepData;

/**
 * Drafts a sequence from three answers: what it is for becomes its name, the steps one line each, and when a step is
 * done the condition each step starts with. The draft opens in the new-sequence editor; nothing is saved before that.
 *
 * @deprecated
 */
final readonly class SequenceDraftBuilder implements DraftBuilder
{
    public const string AGENT = 'Guided sequence draft';

    public function questions(): array
    {
        return [
            DraftQuestionData::from([
                'prompt' => 'What is the sequence for?',
                'suggestions' => ['Releasing a version', 'Reviewing a change', 'Setting up a project'],
            ]),
            DraftQuestionData::from([
                'prompt' => 'What are the steps, in order? Separate them with commas.',
                'suggestions' => ['Plan, build, test', 'Read, change, review', 'Check, fix, check again'],
            ]),
            DraftQuestionData::from([
                'prompt' => 'When is a step done?',
                'suggestions' => ['Its tests pass', 'Someone checked it', 'Its result is written down'],
            ]),
        ];
    }

    public function draft(array $replies): DraftedRecordData
    {
        $draft = DraftReply::of($replies);

        $titles = explode(',', $draft->to(2));
        $trimmed = array_map(trim(...), $titles);
        $named = array_filter($trimmed, fn (string $step) => $step !== '');
        $steps = array_values($named);

        return DraftedRecordData::from([
            'fields' => [
                'name' => $draft->firstReplyCutTo(SequenceStepData::TEXT_CHARACTER_LIMIT),
                'steps' => implode("\n", $steps),
                'doneWhen' => $draft->to(3),
                'draftedBy' => self::AGENT,
            ],
            'agent' => self::AGENT,
        ]);
    }
}
