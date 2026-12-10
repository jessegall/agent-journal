<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Bus;

use App\Deprecated\Bus\Contracts\CommandBus;
use Illuminate\Support\Facades\Log;
use Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Machinery\Bus\CommandBusTestCase;

/**
 * The bus under Octane: each request on one booted app gets its own bus with its own actor, also
 * after a request that ended in an exception.
 */
#[TestsMachinery(CommandBus::class)]
final class CommandBusOctaneTest extends CommandBusTestCase
{
    public function test_each_request_gets_its_bus_with_its_actor(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));
        $first = $this->app->make(CommandBus::class);

        $this->assertThrows(fn () => $first->run(new RefuseNoteCommand('first request fails')), NoteRefused::class);

        $this->app->forgetScopedInstances();
        $this->journal->actAsAgentIds(TestId::of(9), TestId::of(90));
        $second = $this->app->make(CommandBus::class);
        $log = Log::spy();
        $second->run(new WriteNoteCommand('second request'));

        $this->assertNotSame($first, $second);
        $log->shouldHaveReceived('info')->withArgs(
            fn (string $line, array $context) => $context['actor'] === 'agent:'.TestId::of(9),
        );
    }
}
