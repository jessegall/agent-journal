<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\Some;
use App\Engine\States\CombinedResponse;
use App\Engine\States\StateResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CombinedResponse::class)]
final class CombinedResponseTest extends EngineTestCase
{
    private const string READ = 'Read the skill first.';

    private const string REPLY = 'Answer the message first.';

    private const string CLASSIFY = 'Classify the command first.';

    public function test_a_single_refusal_stands_as_it_is(): void
    {
        $combined = self::combine([], [StateResponse::deny(self::READ)], []);

        $this->assertSame(HookDecision::Deny, $combined->decision());
        $this->assertSame(self::READ, $combined->reason()->get());
    }

    public function test_every_refusal_is_shown_in_a_numbered_list_the_topmost_first_and_the_same_one_once(): void
    {
        $combined = self::combine(
            [StateResponse::deny(self::READ), StateResponse::deny(self::REPLY)],
            [StateResponse::deny(self::READ)],
            [StateResponse::deny(self::CLASSIFY)],
        );

        $this->assertSame(HookDecision::Deny, $combined->decision());

        $this->assertSame([
            __('core.prompts.refusals'),
            '1. '.self::READ,
            '2. '.self::REPLY,
            '3. '.self::CLASSIFY,
        ], explode("\n", $combined->reason()->get()));
    }

    public function test_of_one_topic_only_the_first_refusal_is_shown(): void
    {
        $topic = new Some('memory');
        $keep = StateResponse::refuseStop(self::READ, $topic);
        $weigh = StateResponse::refuseStop(self::REPLY, $topic);

        $combined = self::combine([$keep], [$weigh]);

        $this->assertStringNotContainsString(self::REPLY, $combined->reason()->get());
        $this->assertSame([true, false], [$combined->shows($keep), $combined->shows($weigh)]);
    }

    public function test_a_refused_stop_says_once_that_the_words_are_kept(): void
    {
        $combined = self::combine([StateResponse::refuseStop(self::READ)], [StateResponse::refuseStop(self::REPLY)]);

        $lines = explode("\n", $combined->reason()->get());

        $this->assertCount(4, $lines);
        $this->assertSame(__('core.prompts.words_are_kept'), array_last($lines));
    }

    public function test_a_refusal_below_a_frame_that_allows_is_not_shown(): void
    {
        $refusal = StateResponse::deny(self::READ);

        $combined = self::combine([StateResponse::allow()], [$refusal]);

        $this->assertSame(HookDecision::Allow, $combined->decision());
        $this->assertTrue($combined->reason()->isEmpty());
        $this->assertFalse($combined->shows($refusal));
    }

    public function test_a_frame_that_allows_changes_nothing_below_a_refusal(): void
    {
        $combined = self::combine([StateResponse::deny(self::READ)], [StateResponse::allow()]);

        $this->assertSame(HookDecision::Deny, $combined->decision());
        $this->assertSame(self::READ, $combined->reason()->get());
    }

    public function test_a_stop_stands_alone_wherever_it_comes_from(): void
    {
        $stop = StateResponse::stop(self::REPLY);

        $sameFrame = self::combine([StateResponse::deny(self::READ), $stop]);
        $below = self::combine([StateResponse::deny(self::READ)], [$stop], [StateResponse::deny(self::CLASSIFY)]);

        foreach ([$sameFrame, $below] as $combined) {
            $this->assertSame(HookDecision::Stop, $combined->decision());
            $this->assertSame(self::REPLY, $combined->reason()->get());
        }
    }

    /**
     * The responses of the frames together, the top one first.
     *
     * @param  list<StateResponse>  ...$frames
     * @return CombinedResponse
     */
    private static function combine(array ...$frames): CombinedResponse
    {
        $combined = new CombinedResponse();

        foreach ($frames as $responses) {
            $combined->addFrame($responses);
        }

        return $combined;
    }
}
