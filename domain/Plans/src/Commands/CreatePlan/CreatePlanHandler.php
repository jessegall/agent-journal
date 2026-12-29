<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePlan;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\CurrentRun;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Jobs\MarkNewPlan;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanMainActorReader;
use Generator;

#[Handles(CreatePlanCommand::class)]
final readonly class CreatePlanHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $run,
        private CurrentInbox $inbox,
        private PlanMainActorReader $owners,
    ) {}

    /**
     * Creates the plan with the next number, links it to the messages it comes from, and marks it in the chat its writer
     * works in.
     *
     * @param  Actor  $actor
     * @param  CreatePlanData  $data
     * @return Generator<int, BusMessage, mixed, Plan>
     */
    public function handle(Actor $actor, CreatePlanData $data): Generator
    {
        $inboxId = $this->inbox->id();
        $mainActorId = $this->owners->mainActorIdOf($actor);
        $plan = Plan::create($actor, $mainActorId, $inboxId, $data);

        $planReference = RecordReference::to(Plan::class, $plan->id)->toText();

        foreach (array_unique($data->messages) as $messageId) {
            $messageReference = RecordReference::to(Message::class, $messageId)->toText();

            yield new CreateLinkCommand($messageReference, $planReference);
        }

        yield new MarkNewPlan($plan->id, $this->run->origin());

        return $plan;
    }
}
