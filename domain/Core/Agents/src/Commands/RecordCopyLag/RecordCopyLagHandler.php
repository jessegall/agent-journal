<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordCopyLag;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\CopyLagPrompt;
use Generator;

/**
 * Keeps how far the copy of an agent lies behind, and has its parent notified once of files both sides changed.
 */
#[Handles(RecordCopyLagCommand::class)]
final readonly class RecordCopyLagHandler extends CommandHandler
{
    public function __construct(private CopyLagPrompt $prompt) {}

    /**
     * Keeps the lag, and holds a notice for the parent when it names a file the last one did not.
     *
     * @param  RecordCopyLagCommand  $command
     * @param  Agent  $agent
     * @return Generator<int, HoldAgentNoticeCommand>
     */
    public function handle(RecordCopyLagCommand $command, Agent $agent): Generator
    {
        $hasNewFiles = $command->lag->hasNewFilesSince($agent->copy_lag);

        $agent->fallBehind($command->lag);

        if (! $hasNewFiles || ! $this->prompt->isWantedBy($agent->actor_id)) {
            return;
        }

        foreach (Agent::query()->parentOf($agent->actor_id)->option() as $parent) {
            $source = "copy-lag:{$agent->id}:{$command->lag->commit}";
            $text = CopyLagPrompt::forParent($agent->name, $command->lag);

            yield new HoldAgentNoticeCommand($parent->actor_id, HoldAgentNoticeData::new($source, $text));
        }
    }
}
