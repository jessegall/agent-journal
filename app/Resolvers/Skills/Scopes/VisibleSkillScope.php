<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Skills\Models\Skill;
use App\Skills\Repositories\Support\SkillContextReader;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A skill of the journal's own environment, by its id.
 *
 * @implements RecordScope<Skill>
 */
final readonly class VisibleSkillScope implements RecordScope
{
    public function __construct(private string $skillId) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof Skill;
    }

    /**
     * @param  JournalBuilder<Skill>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->visibleIn(SkillContextReader::ENVIRONMENT)->whereKey($this->skillId);
    }
}
