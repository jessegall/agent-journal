<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations;

use App\Deprecated\Http\Pages\Data\DraftedRecordData;
use App\Messages\Data\DraftQuestionData;
use App\Deprecated\Http\Navigation\Contracts\DraftBuilder;

/**
 * A draft producer with three questions that drafts a title from the first answer.
 */
final class StubDraftBuilder implements DraftBuilder
{
    public const string AGENT = 'Agent 1';

    public function questions(): array
    {
        return array_map(
            fn (int $number) => new DraftQuestionData(self::prompt($number), ['Yes', 'No']),
            [1, 2, 3],
        );
    }

    public function draft(array $replies): DraftedRecordData
    {
        return new DraftedRecordData(['title' => $replies[0]], self::AGENT);
    }

    /**
     * The prompt of the numbered question it asks.
     */
    public static function prompt(int $number): string
    {
        return "Question {$number}";
    }
}
