<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\Tone;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Enums\ConsoleStream;
use Domain\Chat\Support\Cards\ConsoleOutput;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\StateLabel;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One stream of one part of a run, as a dock shows it: the latest attempt's bounded tail, read without recording any
 * evidence. Its key names the run, the part and the stream, never an output row or a file.
 */
final class DockedOutput extends Dto implements Dockable
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly int $part,
        public readonly OutputStream $stream,
        private readonly int $attempt,
        private readonly array $lines,
        private readonly bool $isTruncated,
    ) {}

    public static function keyOf(string $runId, int $part, OutputStream $stream): string
    {
        return "{$runId}:{$part}:{$stream->value}";
    }

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity(self::keyOf($this->runId, $this->part, $this->stream));
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $attempt = $this->attempt > 1 ? " (attempt {$this->attempt})" : '';
        $label = "Part {$this->part} · {$this->stream->value}{$attempt}";

        if ($this->lines === []) {
            $waiting = new StateLabel('state', 'Waiting for output', Tone::Muted);

            return DockCard::ofParts(new DockHeader($label, Icon::Terminal, $waiting));
        }

        $output = new ConsoleOutput('output', ConsoleStream::of($this->stream), $this->lines, $this->isTruncated);

        return DockCard::ofParts(new DockHeader($label, Icon::Terminal), $output);
    }
}
