<?php

declare(strict_types=1);

namespace App\Engine\Utils;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Sleep;

/**
 * Has workers that need the same answer at the same moment read it once: the first one reads, the others wait for what
 * it found. Nothing is changed under it, so one that waited too long reads the answer itself.
 */
final readonly class SharedAnswers
{
    /**
     * How often a worker looks whether the answer is there, in milliseconds.
     */
    private const int LOOK_MILLISECONDS = 250;

    public function __construct(private Repository $cache) {}

    /**
     * The answer under the key, read when nobody read it in the seconds before.
     *
     * @template TAnswer of array<array-key, mixed>|string
     *
     * @param  string  $key
     * @param  int  $keptSeconds  how long the answer counts for those who come later
     * @param  int  $readSeconds  how long a read may take before another worker does it too
     * @param  Closure(): TAnswer  $read
     * @param  Option<Closure(TAnswer): bool>  $isKept  which answers count for others; none when all do
     * @return TAnswer
     */
    public function remember(
        string $key,
        int $keptSeconds,
        int $readSeconds,
        Closure $read,
        Option $isKept = new None(),
    ): array|string {
        $reading = "{$key}:reading";

        if (! $this->cache->has($key) && ! $this->cache->add($reading, true, $readSeconds)) {
            Sleep::for(self::LOOK_MILLISECONDS)->milliseconds()->while(fn (): bool => $this->cache->has($reading));
        }

        foreach (Option::fromValue($this->cache->get($key)) as $known) {
            return $known;
        }

        try {
            $answer = $read();

            if ($isKept->map(static fn (Closure $keeps): bool => $keeps($answer))->getOrElse(true)) {
                $this->cache->put($key, $answer, $keptSeconds);
            }

            return $answer;
        } finally {
            $this->cache->forget($reading);
        }
    }
}
