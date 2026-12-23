<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

/**
 * A process that runs in a slot others wait for: whose it is, what it is and how long it runs.
 */
final readonly class QueueSlotHolder
{
    /**
     * @param  string  $agentName
     * @param  string  $name  the few words the agent gave the process
     * @param  int  $number  the number the process goes by
     * @param  int  $minutes  how long it runs
     */
    public function __construct(
        public string $agentName,
        public string $name,
        public int $number,
        public int $minutes,
    ) {}

    /**
     * The holder as another agent reads it, which can look the process up by its number.
     */
    public function label(): string
    {
        return __('core.engine.shell.queue_slot_holder.label', [
            'agent' => $this->agentName,
            'name' => $this->name,
            'process' => $this->number,
            'minutes' => $this->minutes,
        ]);
    }

    /**
     * The holder in a few words: the name of the agent and how long its process runs.
     */
    public function shortLabel(): string
    {
        return __('core.engine.shell.queue_slot_holder.short_label', [
            'agent' => $this->agentName,
            'minutes' => $this->minutes,
        ]);
    }
}
