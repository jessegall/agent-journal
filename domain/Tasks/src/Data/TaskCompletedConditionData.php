<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Data\TriggerConditionData;
use Override;

/**
 * A task of the agent was completed; nothing more is chosen.
 */
final class TaskCompletedConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'task.completed';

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
        return __('tasks.prompts.your_task_completed');
    }
}
