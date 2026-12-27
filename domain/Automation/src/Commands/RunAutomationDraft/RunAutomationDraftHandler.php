<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomationDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseChain;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Data\DraftRunData;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftAccess;
use Domain\Automation\Support\DraftAssembler;
use Domain\Automation\Support\EditorAccess;
use Domain\Automation\Support\ReachAccess;
use Generator;

#[Handles(RunAutomationDraftCommand::class)]
final readonly class RunAutomationDraftHandler extends CommandHandler
{
    public function __construct(
        private DraftAssembler $assembler,
        private DraftAccess $draftAccess,
        private ReachAccess $reachAccess,
        private EditorAccess $editorAccess,
        private CauseChain $chain,
    ) {}

    /**
     * Has the work done once the run is stored; a check runs in the background.
     *
     * @param  RunAutomationDraftCommand  $command
     * @param  AutomationDraft  $draft
     * @param  Actor  $actor
     * @return Generator<int, Job, mixed, DraftRunData>
     */
    public function handle(RunAutomationDraftCommand $command, AutomationDraft $draft, Actor $actor): Generator
    {
        $request = $command->data->requestKey;
        $trial = $draft->lockedTrial();

        foreach ($trial->flatMap(static fn (Automation $one): Option => $one->runOfRequest($request)) as $run) {
            return DraftRunData::of($run);
        }

        $draft->assertVersion($command->version);

        $this->draftAccess->assertMayStart($actor, $draft);

        $drafted = $this->assembler->assemble($draft, $actor);
        $automation = $trial->getOrCall(static fn () => Automation::forDraft($drafted->maker));

        $automation->takeDraft($drafted, $this->editorAccess);

        $draft->keepTrial($automation);

        $this->reachAccess->assertMayRun($actor, $automation);

        if ($automation->trigger->isCheck()) {
            foreach ($automation->startCheck(manual: true) as $attempt) {
                yield new PerformCheck($automation->id, $attempt, $automation->edited_version, manual: true);
            }

            return DraftRunData::started();
        }

        $run = $automation->runNow($request, chain: $this->chain->current());

        if ($run->status->is(RunStatus::Waiting)) {
            yield new PerformAutomationRun($run->id, new Some($actor->actorId()))->onConnection('sync');
        }

        return DraftRunData::of($run);
    }
}
