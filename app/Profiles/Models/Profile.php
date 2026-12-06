<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Accounts\Events\ProfileRetired;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileKey;
use App\Profiles\Resources\ProfileResource;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property string $id
 * @property ProfileKey $key
 * @property string $label
 * @property string $description
 * @property string|null $current_revision_id
 * @property CarbonImmutable|null $retired_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[UsePolicy(ProfilePolicy::class)]
final class Profile extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => StringValueCast::class.':'.ProfileKey::class,
            'retired_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new profile under the key, named and described, before its first revision.
     */
    public static function create(ProfileKey $key, string $label, string $description): self
    {
        $profile = new self();
        $profile->key = $key;
        $profile->name($label, $description);
        $profile->saveAndAssert();

        return $profile;
    }

    // ----------[ Mutations ]----------

    /**
     * Puts the profile back into new starts under the label and description given, when it was retired.
     */
    public function activateAs(string $label, string $description): void
    {
        $this->name($label, $description);
        $this->retired_at = null;
        $this->saveAndAssert();
    }

    /**
     * Makes the revision the one new starts of the profile run.
     */
    public function useRevision(ProfileRevision $revision): void
    {
        $this->current_revision_id = $revision->id;
        $this->saveAndAssert();
    }

    /**
     * Takes the profile out of new starts; its key and revisions stay.
     */
    public function retire(): void
    {
        $this->retired_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new ProfileRetired($this->id));
    }

    // ----------[ Predicates ]----------

    public function isRetired(): bool
    {
        return $this->retired_at !== null;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileResource
    {
        return ProfileResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The profile with this key, retired or not, locked until the transaction ends.
     *
     * @throws ProfileMissing
     */
    public static function findLockedByKey(ProfileKey $key): self
    {
        return self::locked()->withKey($key)->firstOr(ProfileMissing::throwing()->for($key));
    }

    /**
     * The profile with this key, retired or not.
     *
     * @throws ProfileMissing
     */
    public static function findByKey(ProfileKey $key): self
    {
        return self::query()->withKey($key)->firstOr(ProfileMissing::throwing()->for($key));
    }

    public static function hasCurrent(ProfileKey $key): bool
    {
        return self::query()->withKey($key)->unretired()->exists();
    }

    /**
     * Every current profile the user picks, by key: the system profiles only the journal runs are left out.
     *
     * @return Collection<int, self>
     */
    public static function findCurrent(): Collection
    {
        return self::query()->listed()->unretired()->inKeyOrder()->get();
    }

    /**
     * The current profiles among these keys, by key; a retired or unknown key is left out.
     *
     * @param  list<string>  $keys
     * @return list<self>
     */
    public static function findCurrentWithKeys(array $keys): array
    {
        return array_values(self::query()->withKeys($keys)->unretired()->inKeyOrder()->get()->all());
    }

    /**
     * Every profile the user sees, current ones and retired ones, by key; the system profiles are left out.
     *
     * @return list<self>
     */
    public static function findListed(int $limit): array
    {
        return array_values(self::query()->listed()->inKeyOrder()->limit($limit)->get()->all());
    }

    // ----------[ Scopes ]----------

    /**
     * The current revision of each profile named by its key, with the key beside it.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function currentRevisionsOf(Builder $query, array $keys): void
    {
        $query->whereIn('key', $keys)->select(['key', 'current_revision_id']);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withKey(Builder $query, ProfileKey $key): void
    {
        $query->where('key', $key->key);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function withKeys(Builder $query, array $keys): void
    {
        $query->whereIn('key', $keys);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unretired(Builder $query): void
    {
        $query->whereNull('retired_at');
    }

    /**
     * Names the profile as a reader sees it: its label and the sentence that describes it, empty when none was given.
     */
    public function name(string $label, string $description): void
    {
        $this->label = $label;
        $this->description = $description;
    }

    /**
     * The profiles the user sees and picks: every one but the system profiles only the journal runs.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $systemKeys = array_map(strval(...), ProfileBase::systemKeys());

        $query->whereNotIn('key', $systemKeys);
    }

    /**
     * The profiles in the order of their key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inKeyOrder(Builder $query): void
    {
        $query->orderBy('key');
    }
}
