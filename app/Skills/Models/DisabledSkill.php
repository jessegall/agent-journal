<?php

declare(strict_types=1);

namespace App\Skills\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\HasActorColumns;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Skills\Dtos\SkillKey;
use App\Skills\Events\SkillDisabled;
use App\Skills\Events\SkillEnabled;
use App\Skills\Resources\DisabledSkillResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * A skill switched off for the whole journal, by whom: while its row exists no agent is given the skill.
 *
 * @property string $id
 * @property string $skill_key
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class DisabledSkill extends JournalModel implements RootModel
{
    use HasActorColumns;
    use Linkable;

    /**
     * The most disabled skills a list reads.
     */
    private const int MOST_LISTED = 1000;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The skill is switched off for the whole journal by the actor.
     */
    public static function create(SkillKey $key, ActorReference $actor): self
    {
        $disabledSkill = new self();
        $disabledSkill->skill_key = $key->key;
        $disabledSkill->actor_type = $actor->type;
        $disabledSkill->actor_id = $actor->id;
        $disabledSkill->saveAndAssert();
        $disabledSkill->raise(new SkillDisabled($key->key));

        return $disabledSkill;
    }

    // ----------[ Mutations ]----------

    /**
     * The skill is switched on again: its row goes.
     */
    public function enable(): void
    {
        $this->delete();
        $this->raise(new SkillEnabled($this->skill_key));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): DisabledSkillResource
    {
        return DisabledSkillResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofSkill(Builder $query, string $skillKey): void
    {
        $query->where('skill_key', $skillKey);
    }

    /**
     * The disabled skills, as many as a list reads.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listed(Builder $query): void
    {
        $query->limit(self::MOST_LISTED);
    }
}
