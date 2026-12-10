<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\HasActorColumns;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Enums\SkillAccess;
use Carbon\CarbonImmutable;
use Domain\Profiles\Events\ProfileSkillAccessChanged;
use Domain\Profiles\Resources\ProfileSkillResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
 * @property-read Profile $profile
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProfileSkill extends JournalModel
{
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
     * Removes the row: the profile's agents get the skill's default access again.
     */
    public function remove(): void
    {
        $this->deleteAndAssert();
        $this->raise(new ProfileSkillAccessChanged($this->profile_id, $this->skill_key, SkillAccess::Access));
    }

    /**
     * Changes what the profile's agents get to another access than the default.
     */
    public function changeAccess(SkillAccess $access, ActorReference $actor): void
    {
        $this->access = $access;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->saveAndAssert();
        $this->raise(new ProfileSkillAccessChanged($this->profile_id, $this->skill_key, $access));
    }

    // ----------[ Getters ]----------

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

    /**
     * The profile the record belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id');
    }
}
