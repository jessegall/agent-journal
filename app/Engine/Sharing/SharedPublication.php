<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\Shareable;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\RecordReference;
use App\Engine\Records\SharedPage;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Models\SharedLinkLease;
use Illuminate\Contracts\Filesystem\Factory;

/**
 * Checks, at the moment of a press, that a reviewed page may still be given to a link.
 */
final readonly class SharedPublication
{
    public function __construct(
        private SharedRecordReader $records,
        private PublicLinks $links,
        private ReaderRules $rules,
        private Factory $disks,
    ) {}

    /**
     * The reviewed copy of the actor, unchanged, of the record as it is now, made for the address links open at, with the
     * lease held until the change is committed; refused when any of that no longer holds.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $record
     * @param  string  $copyId
     * @param  string  $manifest
     * @return SharedCopy
     *
     * @throws SharedPageRefused
     */
    public function approvable(Actor $actor, RecordReference $record, string $copyId, string $manifest): SharedCopy
    {
        $fingerprint = $this->fingerprintOf($this->records->read($actor, $record))
            ->getOrThrow(SharedPageRefused::notAllowed());

        throw_unless($this->links->areOn(), SharedPageRefused::off());

        $address = $this->links->address()->getOrThrow(SharedPageRefused::noAddress());
        $rules = $this->rules->number();

        $copy = SharedCopy::query()->forRecords($record->type, [$record->id])->whereKey($copyId)
            ->where('owner_actor_id', $actor->actorId())->whereNull('approved_at')->option()
            ->filter(fn (SharedCopy $copy): bool => $copy->manifest_hash === $manifest
                && $copy->source_fingerprint === $fingerprint
                && $copy->writer_rules === $rules
                && $copy->safety_number >= ReaderRules::OLDEST_SAFE_COPY
                && $this->isFor($copy, $address)
                && $this->isIntact($copy))
            ->getOrThrow(SharedPageRefused::changed());

        throw_unless(SharedLinkLease::holdFor($address, $rules, $record->type), SharedPageRefused::noAddress());

        return $copy;
    }

    /**
     * The fingerprint of the texts the record shares now; none when it shares none.
     *
     * @param  RootModel  $record
     * @return Option<string>
     */
    private function fingerprintOf(RootModel $record): Option
    {
        $shared = $record instanceof Shareable ? $record->sharedPage() : new None();

        return $shared->map(static fn (SharedPage $page): string => $page->fingerprint());
    }

    /**
     * Whether the copy was reviewed for the address.
     */
    private function isFor(SharedCopy $copy, LinkAddress $address): bool
    {
        return $copy->origin === $address->origin && $copy->door === $address->door->value;
    }

    /**
     * Whether the file is still the one that was reviewed.
     */
    private function isIntact(SharedCopy $copy): bool
    {
        $disk = $this->disks->disk(SharedCopy::DISK);
        $path = "{$copy->id}/1";

        return $disk->exists($path) && $disk->size($path) === $copy->bytes
            && hash('sha256', (string) $disk->get($path)) === $copy->digest;
    }
}
