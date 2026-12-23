<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\Data\CauseData;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(CauseData::class)]
final class CauseDataTest extends EngineTestCase
{
    public function test_a_chain_holds_who_took_part_in_it_and_ends_at_ten_steps(): void
    {
        $cause = CauseData::startedBy('run', 'automation:1');

        for ($step = 2; $step < CauseData::LIMIT; $step++) {
            $cause = $cause->followedBy("automation:{$step}");
        }

        $this->assertTrue($cause->holds('automation:1'));
        $this->assertFalse($cause->holds('automation:10'));
        $this->assertFalse($cause->isAtLimit());
        $this->assertTrue($cause->followedBy('automation:10')->isAtLimit());
        $this->assertTrue($cause->deeper()->isAtLimit());
        $this->assertSame('run', $cause->root);
    }

    public function test_what_two_chains_led_to_holds_both_and_is_as_long_as_the_longer_one(): void
    {
        $short = CauseData::startedBy('one', 'automation:1');
        $long = CauseData::startedBy('two', 'automation:2')->followedBy('automation:1');

        $joined = $short->joinedWith($long);

        $this->assertSame('one', $joined->root);
        $this->assertSame(['automation:1', 'automation:2'], $joined->steps);
        $this->assertSame(2, $joined->depth);
    }
}
