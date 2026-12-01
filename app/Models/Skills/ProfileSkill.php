<?php

declare(strict_types=1);

namespace App\Models\Skills;

use App\Concerns\BoundedReads;
use App\Events\Skills\ProfileSkillAccessChanged;
use App\Models\Profiles\Profile;
use App\Models\Support\HasActorColumns;
use App\Models\Support\JournalModel;
use App\Skills\Enums\SkillAccess;
use App\Support\ActorReference;
use App\Values\SkillKey;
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
final class ProfileSkill extends JournalModel
{
    use BoundedReads;
    use HasActorColumns;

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
    public static function record(Profile $profile, SkillKey $key, SkillAccess $access, ActorReference $actor): self
    {
        $profileSkill = new self();
        $profileSkill->profile_id = $profile->id;
        $profileSkill->skill_key = $key->key;
        $profileSkill->access = $access;
        $profileSkill->actor_type = $actor->type;
        $profileSkill->actor_id = $actor->id;
        $profileSkill->saveAndAssert();
        $profileSkill->raise(new ProfileSkillAccessChanged($profile->id, $key->key, $access));

        return $profileSkill;
    }

    // ----------[ Transitions ]----------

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
    public static function findAccessesOf(string $profileId): array
    {
        return self::query()->ofProfile($profileId)->orderBy('skill_key')->limit(1000)->get()
            ->mapWithKeys(fn (self $row) => [$row->skill_key => $row->access])
            ->all();
    }

    // ----------[ Scopes ]----------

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
}
