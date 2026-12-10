<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Data\TerminalSelectorData;
use Domain\Chat\Support\Cards\ConsoleOutput;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One stream of one part of a run, as a dock shows it: the latest attempt's bounded tail, read without recording any
 * evidence. Its key names the run, the part and the stream, never an output row or a file.
 *
 * @deprecated
 */
final class DockedOutput extends Dto implements Dockable
{
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly int $piece,
        public readonly OutputStream $stream,
        private readonly int $attempt,
    ) {}

    public static function keyOf(string $runId, int $piece, OutputStream $stream): string
    {
        return "{$runId}:{$piece}:{$stream->value}";
    }

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity(self::keyOf($this->runId, $this->piece, $this->stream));
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $attempt = $this->attempt > 1 ? " (attempt {$this->attempt})" : '';
        $label = "Part {$this->piece} · {$this->stream->value}{$attempt}";

        $selector = TerminalSelectorData::from([
            'runId' => $this->runId,
            'piece' => $this->piece,
            'stream' => $this->stream,
        ]);

        return DockCard::ofElements(new DockHeader($label, Icon::Terminal), new ConsoleOutput('output', $selector));
    }

    public static function docked(ProcessRun $run, SegmentRun $attempt, OutputStream $stream): self
    {
        return new self($run->id, $attempt->syntax_node, $stream, $attempt->attempt);
    }
}
