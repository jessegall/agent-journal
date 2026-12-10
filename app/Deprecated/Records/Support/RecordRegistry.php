<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Support;

use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Records\Contracts\RecordProvider;
use App\Deprecated\Records\Contracts\RecordProviderRegistration;
use App\Deprecated\Records\Contracts\RecordRegistry as RecordRegistryContract;
use App\Deprecated\Records\Exceptions\RecordProviderInvalid;
use App\Deprecated\Records\Exceptions\UnknownLinkType;
use App\Deprecated\Records\Pages\Data\RecordCard;
use App\Deprecated\Resolvers\Records\RecordLinkResolver;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\RecordReference;
use App\Deprecated\Support\Registry;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;

/**
 * The record providers every domain registered by link alias, and the reader that asks them. An alias nobody
 * registered is refused by name before any class is resolved.
 *
 * @deprecated
 */
#[Singleton]
final class RecordRegistry implements RecordProviderRegistration, RecordRegistryContract
{
    /**
     * @var Registry<class-string<RecordProvider>>
     */
    private readonly Registry $providerOfType;

    public function __construct()
    {
        $this->providerOfType = Registry::once(UnknownLinkType::forAlias(...), RecordProviderInvalid::repeated(...));
    }

    public function register(string $type, string $class): void
    {
        RecordIdentity::assertKnownType($type);

        $refusal = RecordProviderInvalid::notAProvider($type, $class);
        $this->providerOfType->putSubclass($type, $class, RecordProvider::class, $refusal);
    }

    public function types(): array
    {
        return $this->providerOfType->keys();
    }

    public function identify(RecordReference $reference): RecordIdentity
    {
        foreach ($this->providerOfType->keys() as $type) {
            $provider = $this->providerOf($type);

            if ($this->acceptsReferenceType($provider, $reference)) {
                return $provider->identityOf($reference->number);
            }
        }

        throw UnknownLinkType::forAlias($reference->type);
    }

    public function card(RecordIdentity $record): RecordCard
    {
        return $this->providerOf($record->type)->card($record);
    }

    public function visibleCards(array $records): array
    {
        $cards = [];

        foreach (RecordIdentity::groupedByType($records) as $type => $ofType) {
            $cards = [
                ...$cards,
                ...$this->providerOf($type)->visibleCards($ofType),
            ];
        }

        return $cards;
    }

    public function linkedCards(Model $record): array
    {
        $links = RecordLinkResolver::of($record)->resolve();
        $linked = [];

        foreach ($links as $link) {
            [$type, $id] = $link->otherSideFrom($record);

            if ($this->providerOfType->has($type)) {
                $linked[] = new RecordIdentity($type, $id);
            }
        }

        return $this->visibleCards($linked);
    }

    public function requireReadable(RecordIdentity $record): Model&LockingModel
    {
        return $this->providerOf($record->type)->requireReadable($record);
    }

    public function requireWritable(RecordIdentity $record): Model&LockingModel
    {
        return $this->providerOf($record->type)->requireWritable($record);
    }

    /**
     * @throws UnknownLinkType
     */
    private function providerOf(string $type): RecordProvider
    {
        return Container::getInstance()->make($this->providerOfType->get($type));
    }

    private function acceptsReferenceType(
        RecordProvider $provider,
        RecordReference $reference,
    ): bool {
        return $provider->referenceWord() === $reference->type;
    }
}
