<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Scripts\Models\Script;
use PhpOption\None;

/**
 * Finds the scripts whose name holds the words.
 */
final readonly class ScriptSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $scriptRecords = Script::query()->containingWords($words)->limit($limit)->get();

        return array_values($scriptRecords->map(self::hitOf(...))->all());
    }

    /**
     * The search hit for a script.
     */
    private static function hitOf(Script $script): SearchHit
    {
        $address = route('scripts.show', $script->id);
        $record = RecordReference::of($script);

        return new SearchHit(
            $record,
            $script->name,
            None::create(),
            $address,
        );
    }
}
