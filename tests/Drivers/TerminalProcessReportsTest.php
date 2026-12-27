<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\TerminalProcessReports;
use Illuminate\Contracts\Cache\Repository;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalProcessReports::class)]
final class TerminalProcessReportsTest extends EngineTestCase
{
    public function test_the_time_of_the_output_is_the_last_time_it_grew(): void
    {
        $reports = $this->app->make(TerminalProcessReports::class);

        $reports->keepOutput('process-1', '');
        $this->assertTrue($reports->lastPrintedAt('process-1')->isEmpty());

        $reports->keepOutput('process-1', 'one');

        $printedAt = now()->getTimestamp();

        $this->travel(5)->minutes();
        $reports->keepOutput('process-1', 'one');
        $this->assertSame($printedAt, $reports->lastPrintedAt('process-1')->get());

        $reports->keepOutput('process-1', 'one two');
        $this->assertSame(now()->getTimestamp(), $reports->lastPrintedAt('process-1')->get());
    }

    public function test_the_time_of_the_output_is_a_number_from_a_store_that_gives_it_back_as_text(): void
    {
        $cache = $this->app->make(Repository::class);
        $reports = $this->app->make(TerminalProcessReports::class);

        $reports->keepOutput('process-1', 'one');

        $key = 'terminal-process-output:process-1:at';
        $this->assertTrue($cache->has($key));
        $cache->put($key, '1797997634', 60);

        $this->assertSame(1797997634, $reports->lastPrintedAt('process-1')->get());
    }

    public function test_output_that_ends_in_the_middle_of_a_character_is_kept_as_text_a_database_takes(): void
    {
        $reports = $this->app->make(TerminalProcessReports::class);

        $reports->keepOutput('process-1', "one\0 \xe2");

        $this->assertSame('one ?', $reports->outputOf('process-1')->get());
    }

    public function test_the_output_comes_without_the_codes_of_its_colours(): void
    {
        $reports = $this->app->make(TerminalProcessReports::class);

        $reports->keepOutput('process-1', "\e[37;41mERRORS!\e[0m\n\e[32mdone\e[0m");

        $this->assertSame("ERRORS!\ndone", $reports->outputOf('process-1')->get());
    }
}
