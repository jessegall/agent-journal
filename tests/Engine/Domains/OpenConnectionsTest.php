<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\OpenConnections;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenConnections::class)]
final class OpenConnectionsTest extends EngineTestCase
{
    /**
     * The most milliseconds the database gets to end a connection.
     */
    private const int END_MILLISECONDS = 5000;

    public function test_a_connection_is_named_among_the_open_ones_until_its_process_is_gone(): void
    {
        $worker = DB::connectUsing('worker', DB::connection()->getConfig());
        $name = new OpenConnections($worker)->currentName();

        $this->assertContains($name, $this->namesNow());

        // Waits for the end of the process, as the database takes a moment for it.
        DB::select('select pg_terminate_backend(?, ?)', [(int) $name, self::END_MILLISECONDS]);
        DB::purge('worker');

        $names = $this->namesNow();

        $this->assertNotContains($name, $names);
        $this->assertContains($this->app->make(OpenConnections::class)->currentName(), $names);
    }

    /**
     * The names of the connections that are open now, as a new transaction reads them.
     *
     * @return list<string>
     */
    private function namesNow(): array
    {
        DB::statement('select pg_stat_clear_snapshot()');

        return $this->app->make(OpenConnections::class)->names()->pluck('name')->all();
    }
}
