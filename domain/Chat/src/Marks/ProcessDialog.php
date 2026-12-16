<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\ProcessReader;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Data\PageComponentData;
use Carbon\CarbonImmutable;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Data\ProcessMarkData;
use Domain\Chat\Enums\ProcessOutcome;
use Domain\Chat\Models\ChatMark;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * Opens the mark of a command: the command line, how long it ran, the last lines it printed, its segments and what
 * became of it, read again while it runs; the summary alone for a process that is gone or not of the mark's run.
 */
final readonly class ProcessDialog implements MarkDialog
{
    private const string COMPONENT = 'exports/ProcessMark';

    public function __construct(private ProcessReader $processes, private ShellSegmentCache $segments) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function version(): int
    {
        return 1;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ChatMark $mark, Actor $viewer, array $payload): MarkDialogData
    {
        $processId = $mark->process_id->filter(static fn (string $id): bool => $id === ($payload['id'] ?? null));
        $runId = $mark->run_id->getOrElse('');

        $observation = $processId->flatMap(
            fn (string $id): Option => $this->processes->observation($id, $runId, $mark->actor_id),
        );

        foreach ($observation as $seen) {
            return $this->dialogOf($mark, $seen);
        }

        return MarkDialogData::unavailable($mark);
    }

    /**
     * The dialog of the command as it stands now.
     */
    private function dialogOf(ChatMark $mark, ProcessObservation $seen): MarkDialogData
    {
        $outcome = ProcessOutcome::of($seen->process);
        $segments = $this->segments->segmentsOf($seen->requestId);
        $content = ProcessMarkData::fromObservation($seen, $segments, CarbonImmutable::now());
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);

        $dialog = MarkDialogData::content($mark, $component, $content, None::create());

        return $dialog->withStatus($outcome->is(ProcessOutcome::Running), $outcome->label());
    }
}
