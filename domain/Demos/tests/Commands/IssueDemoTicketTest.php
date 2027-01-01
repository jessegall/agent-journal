<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\IssueDemoTicket\IssueDemoTicketCommand;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Models\DemoTicket;
use Domain\Demos\Tests\Support\OpensDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IssueDemoTicketCommand::class)]
final class IssueDemoTicketTest extends EngineTestCase
{
    use OpensDemos;

    public function test_a_ticket_keeps_only_its_digest_and_lasts_a_minute(): void
    {
        $demo = $this->runningDemo();

        $secret = $this->dispatch(new IssueDemoTicketCommand($demo->id, $this->storedSession(), self::JOURNAL));
        $ticket = DemoTicket::query()->sole();

        $this->assertSame(hash('sha256', $secret), $ticket->digest);
        $this->assertStringNotContainsString($secret, json_encode($ticket->getAttributes(), JSON_THROW_ON_ERROR));
        $this->assertSame(1, $ticket->run_number);
        $this->assertSame($this->doorOf($demo), $ticket->door_origin);
        $this->assertTrue($ticket->expires_at->lessThanOrEqualTo(now()->addSeconds(DemoTicket::SECONDS)));
    }

    public function test_a_demo_that_does_not_answer_gets_no_ticket(): void
    {
        $demo = $this->demo();

        $this->expectException(DemoRefused::class);

        $this->dispatch(new IssueDemoTicketCommand($demo->id, $this->storedSession(), self::JOURNAL));
    }
}
