<?php

declare(strict_types=1);

namespace Tests\Support\Skills;

use App\Skills\Models\SkillReadEntry;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A session's newest skill reads, newest first, up to a number of them.
 *
 * @implements RecordScope<SkillReadEntry>
 */
final readonly class NewestSessionReadsScope implements RecordScope
{
    public function __construct(private string $sessionId, private int $mostReads) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof SkillReadEntry;
    }

    /**
     * @param  JournalBuilder<SkillReadEntry>  $query
     */
    public function __invoke(JournalBuilder $query): void
    {
        $this->apply($query);
    }

    public function apply(JournalBuilder $query): void
    {
        $query->ofSession($this->sessionId)->newestFirst()->limit($this->mostReads);
    }
}
