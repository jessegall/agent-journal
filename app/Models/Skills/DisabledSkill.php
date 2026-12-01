<?php

declare(strict_types=1);

namespace App\Models\Skills;

use App\Concerns\BoundedReads;
use App\Events\Skills\SkillDisabled;
use App\Events\Skills\SkillEnabled;
use App\Models\Support\HasActorColumns;
use App\Models\Support\JournalModel;
use App\Support\ActorReference;
use App\Values\SkillKey;
use Carbon\CarbonImmutable;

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
final class DisabledSkill extends JournalModel
{
    use BoundedReads;
    use HasActorColumns;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
        ];
    }

    // ----------[ Constructors ]----------

    public static function disable(SkillKey $key, ActorReference $actor): self
    {
        $disabledSkill = new self();
        $disabledSkill->skill_key = $key->key;
        $disabledSkill->actor_type = $actor->type;
        $disabledSkill->actor_id = $actor->id;
        $disabledSkill->saveAndAssert();
        $disabledSkill->raise(new SkillDisabled($key->key));

        return $disabledSkill;
    }

    // ----------[ Transitions ]----------

    public function enable(): void
    {
        $this->delete();
        $this->raise(new SkillEnabled($this->skill_key));
    }

    // ----------[ Queries ]----------

    public static function findOf(SkillKey $key): self|null
    {
        return self::query()->where('skill_key', $key->key)->first();
    }

    /**
     * The keys of every switched-off skill.
     *
     * @return list<string>
     */
    public static function findKeys(): array
    {
        return array_values(self::query()->limit(1000)->pluck('skill_key')->all());
    }
}
