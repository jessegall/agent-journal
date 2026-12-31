<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\ProviderRead;
use Domain\Integrations\Events\ProviderReadEvent;
use Domain\Integrations\Exceptions\ProviderReadFailed;
use Domain\Integrations\Jobs\ReadFromProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps for a minute what was read at a service for a screen, and has a worker read what is not kept, so no web request
 * waits for a service.
 */
#[Scoped]
final class ProviderReadCache
{
    /**
     * How long, in seconds, a result is kept, and a read that did not end holds back the next one.
     */
    private const int KEPT_SECONDS_LIMIT = 60;

    /**
     * The failures this request took, so each of its values says the same.
     *
     * @var array<string, string>
     */
    private array $failures = [];

    public function __construct(
        private readonly Repository $cache,
        private readonly Dispatcher $jobs,
        private readonly CurrentActor $current,
    ) {}

    /**
     * What was read for the key of the permit; none while a worker reads it. Refused once when the read failed. The
     * caller checked that its user may use the account, as that made the permit.
     *
     * @param  ProviderRead  $read
     * @param  KeyPermit  $permit
     * @param  string  $subject  the repository it is about; empty for the list
     * @return Option<mixed>
     *
     * @throws ProviderReadFailed
     */
    public function get(ProviderRead $read, KeyPermit $permit, string $subject = ''): Option
    {
        $key = self::keyOf($read, $permit, $subject);

        $this->assertNotFailed($key);

        if (! $this->cache->has($key) && $this->cache->add("{$key}:pending", true, self::KEPT_SECONDS_LIMIT)) {
            $actorId = $this->current->actor()->actorId();

            $this->jobs->dispatch(new ReadFromProvider($permit->accountId, $actorId, $read, $subject));

            $this->assertNotFailed($key);
        }

        $kept = $this->cache->get($key);

        if (is_array($kept) && array_key_exists('value', $kept)) {
            return new Some($kept['value']);
        }

        return new None();
    }

    /**
     * Keeps what was read.
     */
    public function keep(ProviderRead $read, KeyPermit $permit, string $subject, mixed $value): void
    {
        $this->end($read, $permit, $subject, ['value' => $value]);
    }

    /**
     * Keeps why it could not be read, for the next screen that looks.
     */
    public function fail(ProviderRead $read, KeyPermit $permit, string $subject, string $message): void
    {
        $this->end($read, $permit, $subject, ['failure' => $message]);
    }

    /**
     * Gives up a read that ended without a result, so it can be started again.
     */
    public function forget(ProviderRead $read, KeyPermit $permit, string $subject): void
    {
        $key = self::keyOf($read, $permit, $subject);

        $this->cache->forget("{$key}:pending");
    }

    /**
     * The broadcasts after which a read for one of the accounts has ended.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @return list<string>
     */
    public function eventsOf(array $accounts): array
    {
        $records = array_map(
            static fn (IntegrationAccount $account): RecordReference => RecordReference::of($account),
            $accounts,
        );

        return DataResolver::broadcastNamesAt([ProviderReadEvent::class], $records);
    }

    /**
     * Refuses when the read failed, and takes the failure out so the next request reads again.
     *
     * @param  string  $key
     *
     * @throws ProviderReadFailed
     */
    private function assertNotFailed(string $key): void
    {
        $kept = $this->cache->get($key);

        if (is_array($kept) && array_key_exists('failure', $kept)) {
            $this->failures[$key] = $kept['failure'];

            $this->cache->forget($key);
        }

        if (array_key_exists($key, $this->failures)) {
            throw ProviderReadFailed::because($this->failures[$key]);
        }
    }

    /**
     * Keeps how a read ended and gives up its hold.
     *
     * @param  ProviderRead  $read
     * @param  KeyPermit  $permit
     * @param  string  $subject
     * @param  array<string, mixed>  $ending
     */
    private function end(ProviderRead $read, KeyPermit $permit, string $subject, array $ending): void
    {
        $key = self::keyOf($read, $permit, $subject);

        $this->cache->put($key, $ending, self::KEPT_SECONDS_LIMIT);

        $this->cache->forget("{$key}:pending");
    }

    /**
     * The key of one read with the key the permit is for, so another sign-in never sees it.
     */
    private static function keyOf(ProviderRead $read, KeyPermit $permit, string $subject): string
    {
        $reference = $permit->referenceFor($permit->host());

        return "provider-read.2:{$reference}:{$read->value}:{$subject}";
    }
}
