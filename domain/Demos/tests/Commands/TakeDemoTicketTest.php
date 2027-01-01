<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\IssueDemoTicket\IssueDemoTicketCommand;
use Domain\Demos\Commands\TakeDemoTicket\TakeDemoTicketCommand;
use Domain\Demos\Models\DemoTicket;
use Domain\Demos\Tests\Support\OpensDemos;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeDemoTicketCommand::class)]
final class TakeDemoTicketTest extends EngineTestCase
{
    use OpensDemos;

    public function test_a_ticket_works_once(): void
    {
        $demo = $this->runningDemo();
        $secret = $this->dispatch(new IssueDemoTicketCommand($demo->id, $this->storedSession(), self::JOURNAL));
        $take = new TakeDemoTicketCommand($secret, self::JOURNAL, $this->doorOf($demo));

        $this->assertTrue($this->dispatch($take)->isDefined());
        $this->assertTrue($this->dispatch($take)->isEmpty());
    }

    #[TestWith(['http://other.example', null])]
    #[TestWith(['null', null])]
    #[TestWith([null, 'http://other-demo.localhost:54720'])]
    public function test_a_ticket_opens_nothing_from_another_page_or_to_another_address(
        string|null $journal,
        string|null $door,
    ): void {
        $demo = $this->runningDemo();
        $secret = $this->dispatch(new IssueDemoTicketCommand($demo->id, $this->storedSession(), self::JOURNAL));
        $take = new TakeDemoTicketCommand($secret, $journal ?? self::JOURNAL, $door ?? $this->doorOf($demo));

        $this->assertTrue($this->dispatch($take)->isEmpty());
        $this->assertSame(1, DemoTicket::query()->count());
    }

    public function test_an_old_ticket_opens_nothing(): void
    {
        $demo = $this->runningDemo();
        $secret = $this->dispatch(new IssueDemoTicketCommand($demo->id, $this->storedSession(), self::JOURNAL));

        $this->travel(DemoTicket::SECONDS + 1)->seconds();

        $take = new TakeDemoTicketCommand($secret, self::JOURNAL, $this->doorOf($demo));

        $this->assertTrue($this->dispatch($take)->isEmpty());
    }

    public function test_a_session_that_ended_gets_no_cookie(): void
    {
        $demo = $this->runningDemo();
        $session = $this->storedSession();
        $secret = $this->dispatch(new IssueDemoTicketCommand($demo->id, $session, self::JOURNAL));

        $this->endSession($session);

        $take = new TakeDemoTicketCommand($secret, self::JOURNAL, $this->doorOf($demo));

        $this->assertTrue($this->dispatch($take)->isEmpty());
    }
}
