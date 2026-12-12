<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\UpdateShellSegment;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\UpdateShellSegmentData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\ShellSegmentCache;

#[Handles(UpdateShellSegmentCommand::class)]
final readonly class UpdateShellSegmentHandler extends CommandHandler
{
    public function __construct(private ShellSegmentCache $segments) {}

    /**
     * Records the segment's start, or its stop and exit code, and raises the matching event.
     *
     * @return iterable<ShellSegmentStarted|ShellSegmentStopped>
     */
    public function handle(UpdateShellSegmentCommand $command, UpdateShellSegmentData $data): iterable
    {
        if ($data->signal === ShellSegmentSignal::Started) {
            $this->segments->start($command->segmentId, $data->at);

            yield new ShellSegmentStarted($command->segmentId);

            return;
        }

        $this->segments->stop($command->segmentId, $data->at, $data->exitCode);

        yield new ShellSegmentStopped($command->segmentId, $data->exitCode);
    }
}
