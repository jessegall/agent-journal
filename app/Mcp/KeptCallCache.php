<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Mcp\Dto\KeptCall;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;

/**
 * Keeps each call a tool asked about for an hour in the cache, for the one actor that made it, to be taken once.
 */
final readonly class KeptCallCache
{
    /**
     * How long a call is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 3600;

    public function __construct(private Repository $cache, private CurrentActor $current) {}

    /**
     * Keeps the call of the acting actor and gives the id that takes it.
     */
    public function keep(KeptCall $call): string
    {
        $id = (string) Str::ulid();

        $kept = [
            'tool' => $call->tool,
            'arguments' => $call->arguments,
        ];

        $this->cache->put($this->keyOf($id), $kept, self::KEPT_SECONDS_LIMIT);

        return $id;
    }

    /**
     * Takes the call with the id, so no other takes it; none when the acting actor has none, or it was taken or is old.
     *
     * @param  string  $id
     * @return Option<KeptCall>
     */
    public function take(string $id): Option
    {
        return Option::fromValue($this->cache->pull($this->keyOf($id)))->map(self::callOf(...));
    }

    /**
     * The call as it was kept.
     *
     * @param  array{tool: string, arguments: array<string, mixed>}  $kept
     * @return KeptCall
     */
    private static function callOf(array $kept): KeptCall
    {
        return new KeptCall($kept['tool'], $kept['arguments']);
    }

    /**
     * The cache key of the id, which names the acting actor, so no other reaches the call.
     */
    private function keyOf(string $id): string
    {
        return "kept-call:{$this->current->actor()->actorId()}:{$id}";
    }
}
