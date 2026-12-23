<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PerformAutomationRun;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationRunResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Does the work of a run as the actor who made its automation and keeps its receipt, both or neither. A run that ended
 * is given back as it is.
 *
 * @extends AutomationCommand<AutomationRunResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class PerformAutomationRunCommand extends AutomationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  Option<string>  $homeInboxId
     * @param  Option<string>  $sourceInboxId
     * @param  Option<string>  $destinationInboxId
     * @param  Option<string>  $callerActorId
     */
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        #[Target(AutomationRun::class)]
        public string $runId,
        #[Target(Inbox::class)]
        public Option $homeInboxId = new None(),
        #[Target(Inbox::class)]
        public Option $sourceInboxId = new None(),
        #[Target(Inbox::class)]
        public Option $destinationInboxId = new None(),
        public Option $callerActorId = new None(),
    ) {}

    /**
     * The run and the inboxes it may read or write, locked for the final permission check.
     *
     * @param  Option<string>  $caller
     */
    public static function forRun(AutomationRun $run, Option $caller): self
    {
        $home = $run->automation->placeReference();
        $source = $run->source_place->map(self::inboxId(...));
        $destination = $run->destination_place->map(self::inboxId(...));
        $homeId = Option::when($home->isOf(Inbox::class), static fn (): string => $home->id);

        return new self($run->automation_id, $run->id, $homeId, $source, $destination, $caller);
    }

    /** The inbox id in a stored reach address. */
    private static function inboxId(string $place): string
    {
        return RecordReference::fromText($place)->id;
    }
}
