<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\States;

use App\Inboxes\Events\InboxOpened;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Exceptions\StateReplyRefused;
use App\Deprecated\States\KeptReplyOrigin;
use Generator;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;

/**
 * A state's answer to a fact keeps its commands and facts in order: the tenth effect and then the implicit terminal
 * null pass, the eleventh effect is refused, and a delegate is the empty answer.
 */
final class KeptReplyOriginTest extends TestCase
{
    private const int LIMIT = 10;

    public function test_the_tenth_effect_and_the_terminal_null_pass(): void
    {
        $reply = (function (): Generator {
            foreach (range(1, self::LIMIT) as $number) {
                yield new InboxOpened("inbox {$number}");
            }
        })();

        $effects = $this->drive($reply);

        $this->assertCount(self::LIMIT, $effects);
    }

    public function test_the_eleventh_effect_is_refused(): void
    {
        $this->expectException(StateReplyRefused::class);

        $reply = (function (): Generator {
            foreach (range(1, self::LIMIT + 1) as $number) {
                yield new WriteNoteCommand("note {$number}");
            }
        })();

        $this->drive($reply);
    }

    public function test_a_delegate_is_the_empty_reply(): void
    {
        $this->assertSame([], $this->drive(StateReplyDecision::delegate()));
    }

    /**
     * @return list<mixed>
     */
    private function drive(mixed $reply): array
    {
        $state = new class extends AgentState {};

        return KeptReplyOrigin::replying($reply, $state, 'onFact', self::LIMIT)->effects();
    }
}
