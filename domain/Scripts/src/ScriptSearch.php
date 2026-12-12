<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Scripts\Models\Script;
use Override;

/**
 * Finds the scripts whose name holds the words.
 */
final readonly class ScriptSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Script::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * The search hit for a script.
     */
    private static function hitOf(Script $script): SearchHit
    {
        return SearchHit::of($script, 'scripts.show', $script->name);
    }
}
