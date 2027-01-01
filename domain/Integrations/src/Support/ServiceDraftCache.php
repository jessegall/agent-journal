<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Session\Session;

/**
 * Keeps a service between the steps that add it: encrypted, for half an hour, and only for who started it in the browser
 * it was started in.
 */
#[Scoped]
final readonly class ServiceDraftCache
{
    /**
     * The minutes a draft is kept.
     */
    private const int MINUTES = 30;

    public function __construct(
        private Repository $cache,
        private Encrypter $encrypter,
        private Session $session,
        private CurrentActor $current,
    ) {}

    /**
     * Keeps the draft, in the place of an earlier one with its id.
     */
    public function keep(ServiceDraftData $draft): void
    {
        $sealed = $this->encrypter->encryptString($draft->toJson());
        $endsAt = now()->addMinutes(self::MINUTES);

        $this->cache->put($this->nameOf($draft->id), $sealed, $endsAt);
    }

    /**
     * The viewer's draft with the id.
     *
     * @param  string  $id
     * @return Option<ServiceDraftData>
     */
    public function find(string $id): Option
    {
        return Option::fromValue($this->cache->get($this->nameOf($id)))
            ->map($this->encrypter->decryptString(...))
            ->map(ServiceDraftData::from(?));
    }

    /**
     * The viewer's draft with the id; refused when it ran out or is none of the viewer's.
     *
     * @param  string  $id
     * @return ServiceDraftData
     *
     * @throws ServiceDraftRefused
     */
    public function get(string $id): ServiceDraftData
    {
        return $this->find($id)->getOrThrow(ServiceDraftRefused::expired());
    }

    /**
     * Forgets the draft.
     */
    public function forget(string $id): void
    {
        $this->cache->forget($this->nameOf($id));
    }

    /**
     * The name the draft is kept under, which another viewer or browser cannot make.
     */
    private function nameOf(string $id): string
    {
        $owner = hash('sha256', "{$this->current->actor()->actorId()}|{$this->session->getId()}");

        return "integrations.service-draft.{$owner}.{$id}";
    }
}
