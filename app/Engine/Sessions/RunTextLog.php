<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Illuminate\Cache\CacheManager;
use Override;

/**
 * Keeps the texts an agent in a terminal wrote since its last message, and passes each piece on to the receivers.
 */
final readonly class RunTextLog implements Contracts\RunTextLog
{
    /**
     * How long the texts of a run are kept after the last piece, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86_400;

    public function __construct(private CacheManager $cache, private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function add(RunOrigin $origin, RunTextPieceData $piece): void
    {
        $texts = $this->writtenIn($origin);

        $text = Option::fromArraysValue($texts, $piece->textId)
            ->map(static fn (string $before): string => $before.$piece->words)
            ->getOrElse($piece->words);

        $texts[$piece->textId] = $text;

        $this->cache->put(self::keyOf($origin), $texts, self::KEPT_SECONDS_LIMIT);

        if (! MessageKeyFilter::allows($text)) {
            return;
        }

        $number = (int) array_search($piece->textId, array_keys($texts), true) + 1;

        foreach (Option::fromValue($piece->words) as $words) {
            $next = new TurnTextPiece(DriverTextType::Reply, $number, $piece->index + 1, $words);

            foreach ($this->receivers() as $receiver) {
                $receiver->receive($origin, $next);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textsOf(RunOrigin $origin): array
    {
        $lengths = $this->lengthsInMessagesOf($origin);
        $texts = [];

        foreach (array_filter($this->writtenIn($origin), MessageKeyFilter::allows(...)) as $textId => $text) {
            $texts[] = trim(substr($text, $lengths[$textId] ?? 0));
        }

        return array_values(array_filter($texts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function markWritten(RunOrigin $origin): void
    {
        $lengths = array_map(strlen(...), $this->writtenIn($origin));

        $this->cache->put(self::lengthsKeyOf($origin), $lengths, self::KEPT_SECONDS_LIMIT);

        $this->forgetShown($origin);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function unwrittenPartOf(RunOrigin $origin, string $closingWords): string
    {
        $texts = $this->writtenIn($origin);

        if ($texts === []) {
            return $closingWords;
        }

        $length = $this->lengthsInMessagesOf($origin)[array_key_last($texts)] ?? 0;
        $written = trim(substr(array_last($texts), 0, $length));

        if (! str_starts_with($closingWords, $written)) {
            return $closingWords;
        }

        return trim(substr($closingWords, strlen($written)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clear(RunOrigin $origin): void
    {
        $this->cache->forget(self::keyOf($origin));
        $this->cache->forget(self::lengthsKeyOf($origin));

        $this->forgetShown($origin);
    }

    /**
     * Has those who show what the run writes let go of it, as a message holds it.
     */
    private function forgetShown(RunOrigin $origin): void
    {
        foreach ($this->receivers() as $receiver) {
            $receiver->forget($origin);
        }
    }

    /**
     * Those who show what an agent writes.
     *
     * @return list<TurnTextReceiver>
     */
    private function receivers(): array
    {
        return $this->journal->extensions()->implementing(TurnTextReceiver::class)->make();
    }

    /**
     * The texts of the run so far, by the driver's own id of each, in the order they were written.
     *
     * @param  RunOrigin  $origin
     * @return array<string, string>
     */
    private function writtenIn(RunOrigin $origin): array
    {
        return $this->cache->get(self::keyOf($origin), []);
    }

    /**
     * How much of each text stands in a message already, in bytes, by the driver's own id of the text.
     *
     * @param  RunOrigin  $origin
     * @return array<string, int>
     */
    private function lengthsInMessagesOf(RunOrigin $origin): array
    {
        return $this->cache->get(self::lengthsKeyOf($origin), []);
    }

    /**
     * The cache key of how much of the texts of a run stands in messages.
     */
    private static function lengthsKeyOf(RunOrigin $origin): string
    {
        return "run-texts-written:{$origin->runId}";
    }

    /**
     * The cache key of the texts of a run.
     */
    private static function keyOf(RunOrigin $origin): string
    {
        return "run-texts:{$origin->runId}";
    }
}
