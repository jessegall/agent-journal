<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * The revision a skill holds now.
 *
 * @implements RecordScope<SkillRevision>
 */
final readonly class CurrentSkillRevisionScope implements RecordScope
{
    public function __construct(private Skill $skill) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof SkillRevision;
    }

    /**
     * @param  JournalBuilder<SkillRevision>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->ofSkill($this->skill)->whereKey($this->skill->current_revision_id);
    }
}
