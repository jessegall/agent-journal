<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Routes;

use Domain\Machines\Http\Controllers\ShowServiceStateController;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowServiceStateController::class)]
final class ShowServiceStateControllerTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_only_the_secret_of_the_service_reads_the_state_with_the_key_of_the_journal(): void
    {
        $this->withExceptionHandling();
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $this->processMachine();
        $this->signOut();

        $this->getJson('/machines/service/state')->assertUnauthorized();
        $this->withToken($this->toService)->getJson('/machines/service/state')->assertUnauthorized();

        $state = $this->withToken($this->toJournal)->getJson('/machines/service/state')->assertOk()->json();

        $this->assertStringContainsString('PRIVATE KEY', $state['journal_key']);
        $this->assertSame(hash('sha256', 'tower'), $state['machines'][0]['key']);
        $this->assertSame('journal.example', $state['doors']['front']);
    }

    public function test_a_journal_without_keys_answers_with_no_key(): void
    {
        $this->reachConnectionService();

        $state = $this->withToken($this->toJournal)->getJson('/machines/service/state')->assertOk()->json();

        $this->assertSame(0, $state['revision']);
        $this->assertNull($state['journal_key']);
    }
}
