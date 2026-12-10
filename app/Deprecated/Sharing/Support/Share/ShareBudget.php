<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Records\Contracts\ShareBudget as ShareBudgetContract;
use App\Deprecated\Records\Exceptions\ShareBudgetExceeded;
use App\Deprecated\Support\Reads\Contracts\ReadMeter;
use Carbon\CarbonImmutable;

/**
 * The work one preview or public read may still do: queries, time, loaded bytes, rendered output, records, links and
 * relation hops. Every provider call of that preview or read is charged to it; providers see only the ShareBudget
 * contract.
 *
 * @deprecated
 */
final class ShareBudget implements ShareBudgetContract
{
    private const int MEBIBYTE = 1_048_576;

    private int $queries = 0;

    private int $textBytes = 0;

    private int $metadataBytes = 0;

    private int $renderedBytes = 0;

    private int $records = 0;

    private int $links = 0;

    private bool $isRunning = false;

    private function __construct(
        public readonly int $mostQueries,
        public readonly int $mostMilliseconds,
        public readonly int $mostLoadedBytes,
        public readonly int $mostRenderedBytes,
        public readonly int $mostRecords,
        public readonly int $mostLinks,
        public readonly int $mostHops,
        private readonly ReadMeter $meter,
        private readonly CarbonImmutable $startedAt,
    ) {}

    /**
     * The budget of an owner's preview: 200 queries, two seconds, 4 MiB of metadata, 1,000 records, 2,000 candidate
     * links and four hops.
     */
    public static function forPreview(ReadMeter $meter): self
    {
        return new self(
            200,
            2_000,
            4 * self::MEBIBYTE,
            4 * self::MEBIBYTE,
            1_000,
            2_000,
            4,
            $meter,
            CarbonImmutable::now(),
        );
    }

    /**
     * The budget of one public read: 32 queries, two seconds, 4 MiB loaded, 2 MiB rendered, and the preview's record,
     * link and hop limits.
     */
    public static function forRead(ReadMeter $meter): self
    {
        return new self(
            32,
            2_000,
            4 * self::MEBIBYTE,
            2 * self::MEBIBYTE,
            1_000,
            2_000,
            4,
            $meter,
            CarbonImmutable::now(),
        );
    }

    /**
     * Runs a piece of record work and charges the queries the read meter counted for it; work run inside it on the
     * same budget is counted once.
     *
     * @template TValue
     *
     * @param  callable(): TValue  $work
     * @return TValue
     *
     * @throws ShareBudgetExceeded
     */
    public function run(callable $work): mixed
    {
        if ($this->isRunning()) {
            return $work();
        }

        $this->isRunning = true;

        try {
            $measurement = $this->meter->measure('share budget', $work);
        } finally {
            $this->isRunning = false;
        }

        $this->recordMeasuredQueries($measurement->counts->queriesRun);

        return $measurement->measuredOutput;
    }

    /**
     * @throws ShareBudgetExceeded
     */
    public function chargeText(int $bytes): void
    {
        $this->textBytes += $bytes;
        $this->assertLoadedBytesWithinBudget();
    }

    /**
     * @throws ShareBudgetExceeded
     */
    public function chargeMetadata(string $text): void
    {
        $this->metadataBytes += strlen($text);
        $this->assertLoadedBytesWithinBudget();
    }

    /**
     * Charges escaped output the response will carry.
     *
     * @throws ShareBudgetExceeded
     */
    public function chargeRendered(int $bytes): void
    {
        $this->renderedBytes += $bytes;

        if ($this->exceedsRenderBudget()) {
            throw ShareBudgetExceeded::forBytes('rendered output', $this->mostRenderedBytes);
        }
    }

    /**
     * Charges records reached, a refused candidate as much as an accepted one.
     *
     * @throws ShareBudgetExceeded
     */
    public function chargeRecords(int $count): void
    {
        $this->records += $count;

        if ($this->exceedsRecordBudget()) {
            throw ShareBudgetExceeded::forNodes($this->mostRecords);
        }

        $this->assertTimeWithinBudget();
    }

    /**
     * @throws ShareBudgetExceeded
     */
    public function chargeLinks(int $count): void
    {
        $this->links += $count;

        if ($this->exceedsLinkBudget()) {
            throw ShareBudgetExceeded::forLinks($this->mostLinks);
        }

        $this->assertTimeWithinBudget();
    }

    /**
     * @throws ShareBudgetExceeded
     */
    public function assertHopsWithinBudget(int $hops): void
    {
        if ($this->exceedsHopBudget($hops)) {
            throw ShareBudgetExceeded::forHops($this->mostHops);
        }
    }

    public function queries(): int
    {
        return $this->queries;
    }

    public function textBytes(): int
    {
        return $this->textBytes;
    }

    public function metadataBytes(): int
    {
        return $this->metadataBytes;
    }

    /**
     * @throws ShareBudgetExceeded
     */
    private function assertLoadedBytesWithinBudget(): void
    {
        if ($this->exceedsLoadedByteLimit()) {
            throw ShareBudgetExceeded::forBytes('loaded records', $this->mostLoadedBytes);
        }
    }

    /**
     * @throws ShareBudgetExceeded
     */
    private function assertTimeWithinBudget(): void
    {
        if ($this->exceedsTimeLimit()) {
            throw ShareBudgetExceeded::forTime($this->mostMilliseconds);
        }
    }

    private function recordMeasuredQueries(int $queries): void
    {
        $this->queries += $queries;

        if ($this->exceedsQueryBudget()) {
            throw ShareBudgetExceeded::forQueries($this->mostQueries);
        }

        $this->assertTimeWithinBudget();
    }

    private function exceedsRenderBudget(): bool
    {
        return $this->renderedBytes > $this->mostRenderedBytes;
    }

    private function exceedsRecordBudget(): bool
    {
        return $this->records > $this->mostRecords;
    }

    private function exceedsLinkBudget(): bool
    {
        return $this->links > $this->mostLinks;
    }

    private function exceedsHopBudget(int $hops): bool
    {
        return $hops > $this->mostHops;
    }

    private function exceedsQueryBudget(): bool
    {
        return $this->queries > $this->mostQueries;
    }

    private function isRunning(): bool
    {
        return (bool) ($this->isRunning);
    }

    private function exceedsLoadedByteLimit(): bool
    {
        return $this->textBytes + $this->metadataBytes > $this->mostLoadedBytes;
    }

    private function exceedsTimeLimit(): bool
    {
        return $this->startedAt->diffInMilliseconds(CarbonImmutable::now()) > $this->mostMilliseconds;
    }
}
