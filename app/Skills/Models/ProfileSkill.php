<?php

declare(strict_types=1);

namespace App\Skills\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Models\Profile;
use App\Records\Contracts\ReadableModel;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Events\ProfileSkillAccessChanged;
use App\Skills\Resources\ProfileSkillResource;
use App\Support\Eloquent\HasActorColumns;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * What one profile's agents get of one skill when it is not the default: none or mandatory. A profile with no row for a
 * skill has access to it.
 *
 * @property string $id
 * @property string $profile_id
 * @property string $skill_key
 * @property SkillAccess $access
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ProfileSkill extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use HasActorColumns;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access' => SkillAccess::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The profile's agents get the skill other than the default: none, or mandatory.
     */
    public static function create(Profile $profile, SkillKey $key, SkillAccess $access, ActorReference $actor): self
    {
        $profileSkill = new self();
        $profileSkill->prepare($profile, $key, $access, $actor);
        $profileSkill->saveAndAssert();
        $profileSkill->raise(new ProfileSkillAccessChanged($profile->id, $key->key, $access));

        return $profileSkill;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes what the profile's agents get; back to the default access, the row goes.
     */
    public function changeAccess(SkillAccess $access, ActorReference $actor): void
    {
        if ($access === SkillAccess::Access) {
            $this->delete();
            $this->raise(new ProfileSkillAccessChanged($this->profile_id, $this->skill_key, $access));

            return;
        }

        $this->access = $access;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->saveAndAssert();
        $this->raise(new ProfileSkillAccessChanged($this->profile_id, $this->skill_key, $access));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileSkillResource
    {
        return ProfileSkillResource::from($this);
    }

    // ----------[ Internals ]----------

    private function prepare(Profile $profile, SkillKey $key, SkillAccess $access, ActorReference $actor): void
    {
        $this->profile_id = $profile->id;
        $this->skill_key = $key->key;
        $this->access = $access;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
    }

    // ----------[ Queries ]----------

    public static function findOf(Profile $profile, SkillKey $key): self|null
    {
        return self::query()->ofProfile($profile->id)->ofSkill($key->key)->first();
    }

    /**
     * Each skill whose access differs from the default for the profile, by skill key in key order.
     *
     * @return array<string, SkillAccess>
     */
    public static function resolveAccessesOf(string $profileId): array
    {
        return self::query()->ofProfile($profileId)->bySkillKey()->limit(1000)->get()
            ->mapWithKeys(fn (self $record) => [$record->skill_key => $record->access])
            ->all();
    }

    /**
     * Each profile whose access to the skill differs from the default, by profile id.
     *
     * @return array<string, SkillAccess>
     */
    public static function resolveAccessesTo(SkillKey $key): array
    {
        return self::query()->ofSkill($key->key)->limit(1000)->get()
            ->mapWithKeys(fn (self $record) => [$record->profile_id => $record->access])
            ->all();
    }

    /**
     * How many profiles cannot load each skill, by skill key; a skill no profile is refused is left out.
     *
     * @return array<string, int>
     */
    public static function resolveNoAccessCounts(): array
    {
        return self::query()->refused()->limit(10000)->get()
            ->countBy(fn (self $record) => $record->skill_key)
            ->all();
    }

    // ----------[ Scopes ]----------

    /**
     * The rows that refuse a profile its skill.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function refused(Builder $query): void
    {
        $query->where('access', SkillAccess::None);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProfile(Builder $query, string $profileId): void
    {
        $query->where('profile_id', $profileId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSkill(Builder $query, string $skillKey): void
    {
        $query->where('skill_key', $skillKey);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function bySkillKey(Builder $query): void
    {
        $query->orderBy('skill_key');
    }
}
