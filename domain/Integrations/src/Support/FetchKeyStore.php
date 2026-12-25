<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\RepositoryAddress;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Keeps the keys with which the journal's own Git reads a repository through the relay, each for a few minutes and only
 * by its digest: for an agent with what the work it was made for counts for, and for a user with the one repository.
 *
 * @phpstan-type FetchKeyEntry array{actorId: string, runIds: list<string>, subjects: list<string>}|array{actorId: string, ownRepository: string}
 */
final readonly class FetchKeyStore
{
    private const int MINUTES = 3;

    private const int KEY_LENGTH = 64;

    public function __construct(private Repository $cache) {}

    /**
     * A new key that reads what the agent may read in the work of the run.
     *
     * @param  string  $actorId
     * @param  Option<DriverRun>  $run
     * @return string
     */
    public function issueFor(string $actorId, Option $run = new None()): string
    {
        return $this->keep([
            'actorId' => $actorId,
            'runIds' => [...$run->map(static fn (DriverRun $found): string => $found->id)],
            'subjects' => $run->map(static fn (DriverRun $found): array => $found->subjects())->getOrElse([]),
        ]);
    }

    /**
     * A new key that reads the one repository with the accounts of the user, and nothing else.
     */
    public function issueForOwn(Actor $user, RepositoryAddress $address): string
    {
        return $this->keep([
            'actorId' => $user->actorId(),
            'ownRepository' => $address->webAddress(),
        ]);
    }

    /**
     * Who the key reads for, while it lasts: an agent with everything its work counted for then and what reached it since,
     * or a user with the one repository.
     *
     * @param  string  $key
     * @return Option<ContainerCaller>
     */
    public function callerWith(#[SensitiveParameter] string $key): Option
    {
        return Option::fromValue($this->cache->get(self::entryOf($key)))->map(self::callerOf(...));
    }

    /**
     * The agent or the user of the entry.
     *
     * @param  FetchKeyEntry  $entry
     * @return ContainerCaller
     */
    private static function callerOf(array $entry): ContainerCaller
    {
        if (isset($entry['ownRepository'])) {
            $address = RepositoryAddress::read($entry['ownRepository'])->get();

            return new ContainerCaller($entry['actorId'], isJournal: true, ownRepository: new Some($address));
        }

        $subjects = $entry['subjects'];

        foreach (DriverRun::query()->whereKey($entry['runIds'])->get() as $run) {
            $subjects = [...$subjects, ...$run->subjects()];
        }

        return new ContainerCaller($entry['actorId'], array_values(array_unique($subjects)), isJournal: true);
    }

    /**
     * A new key with the entry, which is kept under its digest.
     *
     * @param  FetchKeyEntry  $entry
     * @return string
     */
    private function keep(array $entry): string
    {
        $key = Str::random(self::KEY_LENGTH);

        $this->cache->put(self::entryOf($key), $entry, now()->addMinutes(self::MINUTES));

        return $key;
    }

    /**
     * The name of the key's entry, which does not give the key away.
     */
    private static function entryOf(#[SensitiveParameter] string $key): string
    {
        return 'integrations.fetch-key.'.hash('sha256', $key);
    }
}
