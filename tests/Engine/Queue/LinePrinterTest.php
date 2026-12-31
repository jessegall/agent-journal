<?php

declare(strict_types=1);

namespace Tests\Engine\Queue;

use App\Engine\Queue\Console\LinePrinter;
use Illuminate\Contracts\Console\Kernel;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinePrinter::class)]
final class LinePrinterTest extends EngineTestCase
{
    public function test_it_prints_the_queues_and_workers_of_each_line_and_their_redis(): void
    {
        config([
            'database.redis.default' => ['host' => 'redis', 'port' => '6379', 'username' => null, 'password' => 'key', 'database' => '0'],
            'database.redis.options.prefix' => 'journal-',
        ]);

        $console = $this->app->make(Kernel::class);

        $this->assertSame(0, $console->call('journal:print-line', ['lines' => ['long', 'files']]));

        $printed = json_decode($console->output(), true);

        $this->assertSame([['long', 'screens'], ['files']], array_column($printed['lines'], 'queues'));
        $this->assertSame([1, 2], array_column($printed['lines'], 'workers'));
        $this->assertContains('--stop-when-empty-for=120', $printed['lines'][1]['command']);

        $this->assertSame(
            ['redis', 6379, '', 'key', 0, 'journal-'],
            [$printed['host'], $printed['port'], $printed['username'], $printed['password'], $printed['database'], $printed['prefix']],
        );
    }
}
