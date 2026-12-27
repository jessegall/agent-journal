<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Support\TransferRound;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TransferRound::class)]
final class TransferRoundTest extends EngineTestCase
{
    public function test_a_next_round_has_the_next_number(): void
    {
        $round = $this->app->make(TransferRound::class);
        $number = $round->number();

        $round->startNext();

        $this->assertSame($number + 1, $round->number());
    }
}
