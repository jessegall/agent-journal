<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Integrations\Dto\ContainerCaller;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Keeps the keys with which the journal's own Git reads a repository for an agent through the relay, each for a few
 * minutes and only by its digest, with what the work it was made for counts for.
 */
final readonly class FetchKeyStore
{
    private const int MINUTES = 3;

    private const int KEY_LENGTH = 64;

    public function __construct(private Repository $cache, private DriverRunStore $runs) {}

    /**
     * A new key that reads what the agent may read in the work of the run.
     *
     * @param  string  $actorId
     * @param  Option<DriverRunContract>  $run
     * @return string
     */
    public function issueFor(string $actorId, Option $run = new None()): string
    {
        $key = Str::random(self::KEY_LENGTH);

        $entry = [
            'actorId' => $actorId,
            'runIds' => [...$run->map(static fn (DriverRunContract $found): string => $found->id)],
            'subjects' => $run->map(static fn (DriverRunContract $found): array => $found->subjects())->getOrElse([]),
        ];

        $this->cache->put(self::entryOf($key), $entry, now()->addMinutes(self::MINUTES));

        return $key;
    }

    /**
     * The agent the key reads for, while it lasts, with everything its work counted for then and what reached it since.
     *
     * @param  string  $key
     * @return Option<ContainerCaller>
     */
    public function callerWith(#[SensitiveParameter] string $key): Option
    {
        return Option::fromValue($this->cache->get(self::entryOf($key)))->map($this->callerOf(...));
    }

    /**
     * The agent of the entry.
     *
     * @param  array{actorId: string, runIds: list<string>, subjects: list<string>}  $entry
     * @return ContainerCaller
     */
    private function callerOf(array $entry): ContainerCaller
    {
        $subjects = $entry['subjects'];

        foreach ($this->runs->findManyById($entry['runIds']) as $run) {
            $subjects = [...$subjects, ...$run->subjects()];
        }

        return new ContainerCaller($entry['actorId'], array_values(array_unique($subjects)), isJournal: true);
    }

    /**
     * The name of the key's entry, which does not give the key away.
     */
    private static function entryOf(#[SensitiveParameter] string $key): string
    {
        return 'integrations.fetch-key.'.hash('sha256', $key);
    }
}
