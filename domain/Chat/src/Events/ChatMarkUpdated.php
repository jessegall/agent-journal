<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Chat\Contracts\ChatStepEvent;
use Domain\Chat\Events\Concerns\SeparatesSteps;

/**
 * A chat mark learned a detail after it was drawn. Only the pages that are open show it, so nothing is lost when it is
 * not sent.
 */
#[DisplayOnly]
readonly class ChatMarkUpdated implements ChatEvent, ChatStepEvent, ChoosesItsGroups
{
    use SeparatesSteps;

    /**
     * @param  string  $inboxId
     * @param  string  $markId
     * @param  bool  $isStep  whether the mark is a step of an agent, such as a command it ran
     */
    public function __construct(public string $inboxId, public string $markId, public bool $isStep) {}
}
