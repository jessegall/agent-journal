<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Chat\Events\Concerns\TellsStepsApart;

/**
 * A chat mark learned a detail after it was drawn.
 */
readonly class ChatMarkUpdated implements ChatEvent, ChatStepEvent, ChoosesItsGroups
{
    use TellsStepsApart;

    /**
     * @param  string  $inboxId
     * @param  string  $markId
     * @param  bool  $isStep  whether the mark is a step of an agent, such as a command it ran
     */
    public function __construct(public string $inboxId, public string $markId, public bool $isStep) {}
}
