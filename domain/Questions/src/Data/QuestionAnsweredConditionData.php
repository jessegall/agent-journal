<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Data\TriggerConditionData;
use Override;

/**
 * A question of the agent was answered; nothing more is chosen.
 */
final class QuestionAnsweredConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'question.answered';

    public function __construct()
    {
        parent::__construct(self::KEY);
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentPrompt(): string
    {
        return __('questions.prompts.your_question_answered');
    }
}
