<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\AddedRunSubjects;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Integrations\Dto\ContainerCaller;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Keeps the keys with which the journal's own Git reads through the relay, each for one repository, for a few minutes and
 * only by its digest; that of an agent with what the work it was made for counts for.
 *
 * @phpstan-type FetchKeyEntry array{actorId: string, repository: string, runIds: list<string>, subjects: list<string>,
 *     accountId: ?string}
 */
final readonly class FetchKeyKeeper
{
    private const int MINUTES = 3;

    private const int KEY_LENGTH = 64;

    public function __construct(
        private Repository $cache,
        private DriverRunStore $runs,
        private AddedRunSubjects $added,
    ) {}

    /**
     * A new key that reads the one repository for the actor: with the accounts of a user, and for an agent as far as the
     * chats of the run go.
     *
     * @param  string  $actorId
     * @param  RepositoryAddress  $address
     * @param  Option<DriverRunContract>  $run  the work of an agent; none for a user
     * @param  Option<string>  $accountId  the one account of a user the key reads with
     * @return string
     */
    public function issueFor(
        string $actorId,
        RepositoryAddress $address,
        Option $run = new None(),
        Option $accountId = new None(),
    ): string {
        $key = Str::random(self::KEY_LENGTH);

        $entry = [
            'actorId' => $actorId,
            'repository' => $address->webAddress(),
            'runIds' => [...$run->map(static fn (DriverRunContract $found): string => $found->id)],
            'subjects' => $run->map(static fn (DriverRunContract $found): array => $found->subjects())->getOrElse([]),
            'accountId' => $accountId->getOrElse(null),
        ];

        $this->cache->put(self::entryOf($key), $entry, now()->addMinutes(self::MINUTES));

        return $key;
    }

    /**
     * Who the key reads its repository for, while it lasts; an agent with everything its work counted for then and what
     * reached it since.
     *
     * @param  string  $key
     * @return Option<ContainerCaller>
     */
    public function callerWith(#[SensitiveParameter] string $key): Option
    {
        return Option::fromValue($this->cache->get(self::entryOf($key)))->map($this->callerOf(...));
    }

    /**
     * The agent or the user of the entry.
     *
     * @param  FetchKeyEntry  $entry
     * @return ContainerCaller
     */
    private function callerOf(array $entry): ContainerCaller
    {
        $subjects = $entry['subjects'];

        $this->added->readMany($entry['runIds']);

        foreach ($this->runs->findManyById($entry['runIds']) as $run) {
            $subjects = [...$subjects, ...$run->subjects()];
        }

        $address = RepositoryAddress::read($entry['repository'])->get();

        return new ContainerCaller(
            $entry['actorId'],
            array_values(array_unique($subjects)),
            true,
            new Some($address),
            Option::fromValue($entry['accountId'] ?? null),
        );
    }

    /**
     * The name of the key's entry, which does not give the key away.
     */
    private static function entryOf(#[SensitiveParameter] string $key): string
    {
        return 'integrations.fetch-key.'.hash('sha256', $key);
    }
}
