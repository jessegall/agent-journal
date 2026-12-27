<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\Data\ChainData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChainData::class)]
final class ChainDataTest extends EngineTestCase
{
    public function test_a_chain_holds_who_took_part_in_it_and_ends_at_ten_steps(): void
    {
        $cause = ChainData::startedBy('run', 'automation:1');

        for ($step = 2; $step < ChainData::LIMIT; $step++) {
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
        $short = ChainData::startedBy('one', 'automation:1');
        $long = ChainData::startedBy('two', 'automation:2')->followedBy('automation:1');

        $joined = $short->joinedWith($long);

        $this->assertSame('one', $joined->root);
        $this->assertSame(['automation:1', 'automation:2'], $joined->steps);
        $this->assertSame(2, $joined->depth);
    }
}
