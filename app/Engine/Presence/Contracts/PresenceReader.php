<?php

declare(strict_types=1);

namespace App\Engine\Presence\Contracts;

use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

use App\Engine\Presence;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads whether actors count as online, for pages that show it.
 */
#[Scoped]
#[Bind(Presence\PresenceReader::class)]
interface PresenceReader
{
    /**
     * Whether the actor is online; an actor that never gave a sign is offline.
     */
    public function isOnline(string $actorId): bool;

    /**
     * The actors of the list that are online.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function onlineAmong(array $actorIds): array;

    /**
     * Every actor that is online.
     *
     * @return list<string>
     */
    public function onlineActorIds(): array;

    /**
     * When the actor last gave a sign; none for one that never did.
     *
     * @param  string  $actorId
     * @return Option<CarbonImmutable>
     */
    public function lastSignAt(string $actorId): Option;

    /**
     * When each of the actors last gave a sign, by its id; one that never did is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, CarbonImmutable>
     */
    public function lastSignsAt(array $actorIds): array;
}
