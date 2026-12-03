<?php

declare(strict_types=1);

namespace App\Skills\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Skills\Dtos\SkillKey;
use App\Skills\Events\SkillDisabled;
use App\Skills\Events\SkillEnabled;
use App\Skills\Resources\DisabledSkillResource;
use App\Support\Eloquent\HasActorColumns;
use App\Support\Eloquent\JournalModel;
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
 *
 * @mixin \Eloquent
 */
final class DisabledSkill extends JournalModel implements ReadableModel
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): DisabledSkillResource
    {
        return DisabledSkillResource::from($this);
    }

    // ----------[ Queries ]----------

    public static function findOf(SkillKey $key): self|null
    {
        return self::query()->ofSkill($key->key)->first();
    }

    /**
     * The keys of every switched-off skill.
     *
     * @return list<string>
     */
    public static function resolveKeys(): array
    {
        return array_values(self::query()->limit(1000)->pluck('skill_key')->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSkill(Builder $query, string $skillKey): void
    {
        $query->where('skill_key', $skillKey);
    }
}
