<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Domains\Data\ShippedPartValueData;
use App\Engine\Domains\Dto\ShippedVersion;
use App\Engine\Domains\Exceptions\ShippedRefused;
use App\Engine\Domains\ShippedText;
use App\Engine\Options\ClearableOption;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * A record the journal ships and a user may change: a part nobody changed follows every update, and any other stays.
 * The table has shipped_key, shipped_digests, offered_digests, changed_parts, replaced_parts and removed_at.
 *
 * @phpstan-require-implements ShippedRecord
 */
trait ComesShipped
{
    /**
     * The name of the scope that leaves out what a user deleted.
     */
    private const string NOT_REMOVED = 'not-removed';

    /**
     * Leaves what a user deleted out of every query, and notes the changed parts as the record is saved.
     */
    protected static function bootComesShipped(): void
    {
        static::addGlobalScope(self::NOT_REMOVED, static function (Builder $query): void {
            $query->whereNull($query->qualifyColumn('removed_at'));
        });

        static::saving(static function (self $record): void {
            $record->noteChangedParts();
        });
    }

    /**
     * The values and casts of the columns of a shipped record.
     */
    protected function initializeComesShipped(): void
    {
        $this->mergeCasts([
            'shipped_digests' => 'array',
            'offered_digests' => 'array',
            'changed_parts' => 'array',
            'replaced_parts' => 'array',
            'removed_at' => ClearableOption::class,
        ]);

        $this->attributes += [
            'shipped_digests' => '{}',
            'offered_digests' => '{}',
            'changed_parts' => '[]',
            'replaced_parts' => '{}',
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Takes over this version: each part that was not changed gets its text, and each changed part stays. Saves
     * nothing; whether a part got another text.
     */
    public function takeShipped(ShippedVersion $version): bool
    {
        $this->shipped_key = $version->key;

        $current = $this->shippedPartValues();
        $kept = $this->shipped_digests;
        $offered = [];
        $hasNewText = false;

        foreach ($version->parts as $part => $ours) {
            $offered[$part] = ShippedText::digestOf($ours);

            $own = ShippedText::digestOf($current[$part]);
            $isUnchanged = ($kept[$part] ?? $own) === $own;

            if (! $isUnchanged && $own !== $offered[$part]) {
                continue;
            }

            if ($own !== $offered[$part]) {
                $this->setShippedPart(ShippedPartValueData::from([
                    'part' => $part,
                    'value' => $ours,
                ]));

                $hasNewText = true;
            }

            $kept[$part] = $offered[$part];
        }

        $this->shipped_digests = $kept;
        $this->offered_digests = $offered;

        return $hasNewText;
    }

    /**
     * Writes down what each part holds now as what was shipped, where nothing is written down yet, so a change that
     * follows shows. Called before a user changes a part.
     */
    public function rememberShipped(): void
    {
        if (! $this->isShipped()) {
            return;
        }

        $current = array_map(ShippedText::digestOf(...), $this->shippedPartValues());

        $this->shipped_digests += $current;
    }

    /**
     * Gives the parts the text this version ships, and keeps what they held to take back. Saves nothing.
     *
     * @param  ShippedVersion  $version
     * @param  list<string>  $parts
     * @return void
     */
    public function resetToShipped(ShippedVersion $version, array $parts): void
    {
        $current = $this->shippedPartValues();
        $kept = $this->shipped_digests;
        $replaced = [];

        foreach (array_intersect_key($version->parts, array_flip($parts)) as $part => $ours) {
            $kept[$part] = ShippedText::digestOf($ours);

            if ($current[$part] === $ours) {
                continue;
            }

            $replaced[$part] = $current[$part];

            $this->setShippedPart(ShippedPartValueData::from([
                'part' => $part,
                'value' => $ours,
            ]));
        }

        $this->shipped_digests = $kept;
        $this->replaced_parts = $replaced;
    }

    /**
     * Gives the parts the last reset replaced their text again. Saves nothing.
     */
    public function takeBackReplaced(): void
    {
        foreach ($this->replaced_parts as $part => $value) {
            $this->setShippedPart(ShippedPartValueData::from([
                'part' => $part,
                'value' => $value,
            ]));
        }

        $this->replaced_parts = [];
    }

    /**
     * Keeps the user's text of the parts, so the version offered now counts as seen. Saves nothing.
     *
     * @param  list<string>  $parts
     */
    public function keepOwnParts(array $parts): void
    {
        $this->shipped_digests = array_merge(
            $this->shipped_digests,
            array_intersect_key($this->offered_digests, array_flip($parts)),
        );
    }

    /**
     * Keeps the record the acting user deletes, so an update does not bring it back; refused for an agent, and for what
     * the journal cannot work without.
     */
    private function markRemoved(): void
    {
        $this->assertUserChanges(Container::getInstance()->make(CurrentActor::class)->actor());

        if ($this->isEssential()) {
            throw ShippedRefused::essential($this->shippedName());
        }

        $this->removed_at = now();

        $this->save();
    }

    /**
     * Forgets that a user deleted it.
     */
    private function clearRemoval(Actor $actor): void
    {
        $this->assertUserChanges($actor);

        $this->removed_at->clear();

        $this->save();
    }

    /**
     * The roots a command may name, also one a user deleted, so it can be put back.
     *
     * @param  list<string>  $ids
     * @return Collection<string, static>
     */
    public static function findReachable(array $ids): Collection
    {
        $query = static::reachableQuery()->withoutGlobalScope(self::NOT_REMOVED);

        return $query->whereKey($ids)
            ->orderBy($query->getModel()->getKeyName())
            ->get()
            ->toBase()
            ->keyBy(static fn (self $root): string => $root->getKey());
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the journal or an extension ships it.
     */
    public function isShipped(): bool
    {
        return isset($this->attributes['shipped_key']);
    }

    /**
     * Whether a user deleted it.
     */
    public function isRemoved(): bool
    {
        return $this->removed_at->isDefined();
    }

    /**
     * Whether it is kept when this version no longer ships it: one a user changed or deleted.
     */
    public function staysWhenUnshipped(): bool
    {
        return $this->isRemoved() || $this->changedParts() !== [];
    }

    /**
     * Whether the record would change by taking over this version.
     */
    public function isBehindShipped(ShippedVersion $version): bool
    {
        $current = $this->shippedPartValues();

        foreach ($version->parts as $part => $ours) {
            $offered = ShippedText::digestOf($ours);
            $own = ShippedText::digestOf($current[$part]);
            $kept = $this->shipped_digests[$part] ?? $own;

            if (Arr::get($this->offered_digests, $part) !== $offered) {
                return true;
            }

            $isToBeTaken = $kept === $own && $own !== $offered;

            if ($isToBeTaken || $this->isToBeNoted($part, $own, $offered)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the part holds what is offered now and that is not written down as shipped.
     */
    private function isToBeNoted(string $part, string $own, string $offered): bool
    {
        return $own === $offered && Arr::get($this->shipped_digests, $part) !== $offered;
    }

    // ----------[ Getters ]----------

    /**
     * The parts that differ from what was shipped when it was last taken over.
     *
     * @return list<string>
     */
    public function changedParts(): array
    {
        if (! $this->isShipped()) {
            return [];
        }

        $kept = $this->shipped_digests;
        $changed = [];

        foreach ($this->shippedPartValues() as $part => $value) {
            if (isset($kept[$part]) && $kept[$part] !== ShippedText::digestOf($value)) {
                $changed[] = $part;
            }
        }

        return $changed;
    }

    /**
     * The changed parts the journal now ships another text of.
     *
     * @return list<string>
     */
    public function partsWithNewVersion(): array
    {
        return array_values(array_filter($this->changedParts(), $this->hasNewerText(...)));
    }

    /**
     * The parts the last reset replaced.
     *
     * @return list<string>
     */
    public function replacedParts(): array
    {
        return array_keys($this->replaced_parts);
    }

    /**
     * Whether the journal cannot work without it; nothing is, unless its record says so.
     */
    public function isEssential(): bool
    {
        return false;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses anyone but a user to change what the journal ships.
     */
    public function assertUserChanges(Actor $actor): void
    {
        if ($this->isShipped() && ! new UserActorType()->includes($actor)) {
            throw ShippedRefused::userOnly($this->shippedName());
        }
    }

    // ----------[ Internals ]----------

    /**
     * What a refusal calls the record.
     */
    protected function shippedName(): string
    {
        return $this->name;
    }

    /**
     * Writes down which parts differ, so a list can ask for the changed records.
     */
    private function noteChangedParts(): void
    {
        $this->changed_parts = $this->changedParts();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the record shipped under the key.
     *
     * @param  Builder<static>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function shippedAs(Builder $query, string $key): void
    {
        $query->where('shipped_key', $key);
    }

    /**
     * Limits the query to the records shipped under one of the keys.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function shippedUnder(Builder $query, array $keys): void
    {
        $query->whereIn('shipped_key', $keys);
    }

    /**
     * Limits the query to the records shipped under none of the keys.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function shippedOutside(Builder $query, array $keys): void
    {
        $query->whereNotNull('shipped_key')->whereNotIn('shipped_key', $keys);
    }

    /**
     * Limits the query to the records nobody changed.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function unchanged(Builder $query): void
    {
        $query->whereJsonLength('changed_parts', 0);
    }

    /**
     * Limits the query to the shipped records a user changed.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function changedFromShipped(Builder $query): void
    {
        $query->whereJsonLength('changed_parts', '>', 0);
    }

    /**
     * Finds what a user deleted too.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withRemoved(Builder $query): void
    {
        $query->withoutGlobalScope(self::NOT_REMOVED);
    }

    /**
     * Limits the query to the records a user deleted.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function removed(Builder $query): void
    {
        $query->withoutGlobalScope(self::NOT_REMOVED)->whereNotNull('removed_at');
    }

    /**
     * Whether the journal now ships another text of the part.
     */
    private function hasNewerText(string $part): bool
    {
        return ($this->offered_digests[$part] ?? $this->shipped_digests[$part]) !== $this->shipped_digests[$part];
    }
}
