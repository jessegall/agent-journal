<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\Tone;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\Enums\CardWidth;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Support\Marks\SnapshotText;
use Spatie\LaravelData\Data;

/**
 * What a chat mark shows, kept with the mark when its fact is projected: its line, icon, tone, status, state, the
 * detail its dialog shows, the record it opens, how wide its line runs and what it is about. Never a link, a secret or
 * the fact itself.
 *
 * @deprecated
 */
final class MarkSnapshot extends Data
{
    public const int LINE_BYTES = 256;

    public const int STATUS_BYTES = 64;

    public const int DETAIL_BYTES = 2048;

    public const int STORED_BYTES = 4096;

    private const int SHORTEST_LINE_BYTES = 8;

    public function __construct(
        public readonly string $line,
        public readonly Icon $icon,
        public readonly Tone $tone,
        public readonly string $status,
        public readonly StateMark|null $state,
        public readonly string $detail,
        public readonly RecordIdentity|null $destination,
        public readonly CardWidth $width = CardWidth::Fitted,
        public readonly MarkSubject|null $subject = null,
        public readonly string $value = '',
    ) {}

    /**
     * A snapshot within its budget: each text cleaned and cut to its size, then the detail and the line shortened
     * until the whole stored value fits.
     */
    public static function bounded(
        string $line,
        Icon $icon,
        Tone $tone,
        string $status,
        StateMark|null $state,
        string $detail,
        RecordIdentity|null $destination,
        CardWidth $width = CardWidth::Fitted,
        MarkSubject|null $subject = null,
        string $value = '',
    ): self {
        $lineText = SnapshotText::within($line, self::LINE_BYTES);
        $valueText = SnapshotText::within($value, self::LINE_BYTES);
        $statusText = SnapshotText::within($status, self::STATUS_BYTES);
        $detailText = SnapshotText::within($detail, self::DETAIL_BYTES);

        $snapshot = new self(
            $lineText,
            $icon,
            $tone,
            $statusText,
            $state,
            $detailText,
            $destination,
            $width,
            $subject,
            $valueText,
        );

        while (! $snapshot->fitsStorage()) {
            $snapshot = $snapshot->shortened();
        }

        return $snapshot;
    }

    private function fitsStorage(): bool
    {
        return strlen((string) json_encode($this->toArray())) <= self::STORED_BYTES;
    }

    /**
     * The same snapshot a step shorter: the detail first, then the line, which always keeps a character.
     */
    private function shortened(): self
    {
        if (! $this->hasDetail()) {
            $lineBytes = max(intdiv(strlen($this->line), 2), self::SHORTEST_LINE_BYTES);
            $line = SnapshotText::within($this->line, $lineBytes);

            return $this->withTexts($line, '');
        }

        $detail = $this->halfDetail();

        return $this->withTexts($this->line, $detail);
    }

    /**
     * The same snapshot with this line and detail.
     */
    private function withTexts(string $line, string $detail): self
    {
        return new self(
            $line,
            $this->icon,
            $this->tone,
            $this->status,
            $this->state,
            $detail,
            $this->destination,
            $this->width,
            $this->subject,
            $this->value,
        );
    }

    /**
     * The detail cut to half its bytes, or none once that is shorter than the shortest cut.
     */
    private function halfDetail(): string
    {
        $detailBytes = intdiv(strlen($this->detail), 2);

        if ($detailBytes < self::SHORTEST_LINE_BYTES) {
            return '';
        }

        return SnapshotText::within($this->detail, $detailBytes);
    }

    /**

     * @phpstan-assert-if-true !'' $this->detail

     */
    private function hasDetail(): bool
    {
        return $this->detail !== '';
    }
}
