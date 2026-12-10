<?php

declare(strict_types=1);

namespace App\Deprecated\States\Data;

use App\Deprecated\Sessions\Data\TurnRequest;
use Spatie\LaravelData\Data;

/**
 * The one turn a session's turn state has claimed: its request, the text of each origin it carries, so a retry sends
 * each one once, and whether its prompt reached the driver.
 *
 * @deprecated
 */
final class ClaimedTurn extends Data
{
    /**
     * @param  array<string, string>  $texts
     */
    public function __construct(
        public readonly TurnRequest $request,
        public readonly array $texts,
        public readonly bool $isDelivered,
    ) {}

    /**
     * A turn the journal queued for waiting work, not yet handed to the driver.
     *
     * @param  array<string, string>  $texts
     */
    public static function queued(TurnRequest $request, array $texts): self
    {
        return new self($request, $texts, false);
    }

    /**
     * A turn a prompt typed in the terminal opened, the agent's own already.
     *
     * @param  array<string, string>  $texts
     */
    public static function observed(TurnRequest $request, array $texts): self
    {
        return new self($request, $texts, true);
    }

    public function turnId(): string
    {
        return $this->request->id;
    }

    public function isTurn(string $turnId): bool
    {
        return $this->request->id === $turnId;
    }

    /**
     * Whether the turn already carries the work of this origin.
     */
    public function carries(string $originKey): bool
    {
        return in_array($originKey, $this->request->originKeys, true) || isset($this->texts[$originKey]);
    }

    public function delivered(): self
    {
        return clone ($this, ['isDelivered' => true]);
    }

    /**
     * The same turn, carrying the work offered to it as well.
     *
     * @param  array<string, string>  $offered
     */
    public function offering(array $offered): self
    {
        return clone ($this, ['texts' => [...$this->texts, ...$offered]]);
    }
}
