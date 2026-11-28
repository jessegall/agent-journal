<?php

declare(strict_types=1);

namespace Tests\Unit\Stacks;

use App\Events\Inboxes\InboxOpened;
use App\Stacks\Exceptions\StateAnswerRefused;
use App\Stacks\KeptAnswerOrigin;
use App\Support\Decisions\Decision;
use Generator;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;

/**
 * A state's answer to a fact keeps its commands and facts in order: the tenth effect and then the implicit terminal
 * null pass, the eleventh effect is refused, and a delegate is the empty answer.
 */
final class KeptAnswerOriginTest extends TestCase
{
    private const int LIMIT = 10;

    public function test_the_tenth_effect_and_the_terminal_null_pass(): void
    {
        $effects = $this->drive((function (): Generator {
            foreach (range(1, self::LIMIT) as $number) {
                yield new InboxOpened("inbox {$number}");
            }
        })());

        $this->assertCount(self::LIMIT, $effects);
    }

    public function test_the_eleventh_effect_is_refused(): void
    {
        $this->expectException(StateAnswerRefused::class);

        $this->drive((function (): Generator {
            foreach (range(1, self::LIMIT + 1) as $number) {
                yield new WriteNoteCommand("note {$number}");
            }
        })());
    }

    public function test_a_delegate_is_the_empty_answer(): void
    {
        $this->assertSame([], $this->drive(Decision::delegate()));
    }

    /**
     * @return list<mixed>
     */
    private function drive(mixed $answer): array
    {
        return KeptAnswerOrigin::answering($answer, 'State::onFact', self::LIMIT)->effects();
    }
}
