<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use App\Actors\Contracts\AgentTexts;
use App\Drivers\Hooks\Contracts\Work\ReminderContribution as ReminderContributionContract;
use App\Values\AgentText;

/**
 * The reminders the owning domains give an agent when its context starts again: every required one first, then the
 * others in the order added while the budget lasts, then one line saying how many were left out and how to read
 * them. Nothing stored is deleted.
 */
final class ReminderContribution implements ReminderContributionContract
{
    /**
     * @var list<string>
     */
    private array $required = [];

    /**
     * @var list<string>
     */
    private array $others = [];

    public function __construct(private readonly ContextBudget $budget, private readonly AgentTexts $texts) {}

    public function add(AgentText $reminder, bool $isRequired): void
    {
        if ($isRequired) {
            $this->required[] = $this->texts->render($reminder);

            return;
        }

        $this->others[] = $this->texts->render($reminder);
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        $given = $this->required;
        $left = $this->budget->characters;
        $omitted = 0;

        foreach ($this->others as $reminder) {
            if (mb_strlen($reminder) > $left) {
                $omitted++;

                continue;
            }

            $given[] = $reminder;
            $left -= mb_strlen($reminder);
        }

        if ($omitted === 0) {
            return $given;
        }

        return [
            ...$given,
            $this->texts->render(AgentText::of('core.reminders.more', ['count' => $omitted])),
        ];
    }
}
