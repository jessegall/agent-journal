<?php

declare(strict_types=1);

namespace Tests\Engine\SignIns;

use App\Engine\SignIns\FoundSignInReader;
use Domain\JournalLinks\Tunnels\Ngrok;
use Domain\JournalLinks\Tunnels\Tunler;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(FoundSignInReader::class)]
final class FoundSignInReaderTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_it_gives_the_sign_ins_of_one_service_in_their_order(): void
    {
        $this->writeFindings(time());

        $found = $this->app->make(FoundSignInReader::class)->read($this->app->make(Tunler::class));

        $this->assertSame([1, 2], array_column($found, 'number'));
        $this->assertSame('smith', $found[1]->username->get());
        $this->assertSame('b.example', $found[1]->server->get());
    }

    public function test_a_program_that_keeps_no_name_gives_none(): void
    {
        $this->writeFindings(time());

        [$found] = $this->app->make(FoundSignInReader::class)->read($this->app->make(Ngrok::class));

        $this->assertTrue($found->username->isEmpty());
        $this->assertTrue($found->server->isEmpty());
    }

    public function test_nothing_counts_once_the_updater_stopped_reporting(): void
    {
        $this->writeFindings(time() - 300);

        $this->assertSame([], $this->app->make(FoundSignInReader::class)->read($this->app->make(Tunler::class)));
    }

    /**
     * Writes what the updater found, with the time of its report.
     */
    private function writeFindings(int $time): void
    {
        $this->writeReport('sign-ins', "ngrok\t1\t\t\ntunler\t1\tada\ta.example\nbroken\ntunler\t2\tsmith\tb.example\n");
        $this->writeReport('reported', "{$time}\n");
    }
}
