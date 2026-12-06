<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Skills\Enums\GenerationStatus;
use App\Skills\Models\SkillGeneration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * The ready skill generations, newest first.
 *
 * @implements RecordScope<SkillGeneration>
 */
final readonly class ReadyGenerationScope implements RecordScope
{
    public function accepts(Model $model): bool
    {
        return $model instanceof SkillGeneration;
    }

    /**
     * @param  JournalBuilder<SkillGeneration>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->inState(GenerationStatus::Ready)->newestFirst();
    }
}
