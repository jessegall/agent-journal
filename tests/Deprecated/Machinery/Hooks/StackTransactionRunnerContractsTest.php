<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Hooks;

use App\Deprecated\Skills\Contracts\Work\StackTransactionRunner;
use App\Deprecated\States\Contracts\Work\UserStack as UserStackContract;
use App\Deprecated\States\StackTransaction;
use App\Deprecated\States\UserStack;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * Domains reach the stack through three small contracts; each names the private Core class that does the work.
 */
#[TestsMachinery(StackTransactionRunner::class)]
final class StackTransactionRunnerContractsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_each_stack_contract_resolves_to_its_core_implementation(): void
    {
        $this->journal->actAsAgentIds(TestId::of(1), TestId::of(10));

        $this->assertInstanceOf(UserStack::class, $this->app->make(UserStackContract::class));
        $this->assertInstanceOf(StackTransaction::class, $this->app->make(StackTransactionRunner::class));
    }
}
