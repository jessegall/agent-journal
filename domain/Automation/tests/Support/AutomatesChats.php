<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Jobs\StartDueAutomations;
use Domain\Automation\Resources\AutomationResource;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Makes automations that say something in a chat, and lets their time come.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
trait AutomatesChats
{
    /**
     * An automation of the acting actor that says the text in the chat in two minutes.
     */
    private function saying(string $text, string $chatId): AutomationResource
    {
        $trigger = TimeTriggerData::at(CarbonImmutable::now()->addMinutes(2), 'Europe/Amsterdam');

        return $this->sayingOn($trigger, $text, $chatId);
    }

    /**
     * An automation of the acting actor that says the text in the chat when the trigger says so.
     */
    private function sayingOn(TriggerData $trigger, string $text, string $chatId): AutomationResource
    {
        $data = CreateAutomationData::new(
            title: 'Release watch',
            place: RecordReference::to(Inbox::class, $chatId)->toText(),
            trigger: $trigger,
            action: SendMessage::saying($text),
        );

        return $this->dispatch(new CreateAutomationCommand($data));
    }

    /**
     * Goes on to the time of the automations, and runs them as the clock does.
     */
    private function runWhatIsDue(): void
    {
        $this->travel(5)->minutes();

        $this->app->make(CurrentActor::class)->withoutActor(
            fn () => $this->app->call([new StartDueAutomations(), 'handle']),
        );
    }
}
