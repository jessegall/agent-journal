<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Drivers\DisposableAgents\DisposableAttempt;
use App\Engine\Drivers\DisposableAgents\DisposableAttemptLog;
use App\Engine\Drivers\DisposableAgents\PromptAnswer;
use App\Engine\Drivers\Enums\PromptFailure;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DisposableAttemptLog::class)]
final class DisposableAttemptLogTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_old_try_stays_until_its_tokens_are_counted(): void
    {
        $this->actor();

        $log = $this->app->make(DisposableAttemptLog::class);
        $accountId = $this->codexAccount('Codex');

        $uncountedId = $this->settledTry($log, 'to count', $accountId, new Some(120));
        $countedId = $this->settledTry($log, 'counted', $accountId, new Some(80));

        $this->settledTry($log, 'nothing measured', $accountId, new None());

        $log->markCounted($countedId);

        $this->travel(61)->days();

        $log->deleteOld();

        $keptIds = array_map(static fn (DisposableAttempt $kept): string => $kept->id, $log->uncounted());

        $this->assertDatabaseCount('disposable_attempts', 1);
        $this->assertSame([$uncountedId], $keptIds);

        $log->markCounted($uncountedId);
        $log->deleteOld();

        $this->assertDatabaseCount('disposable_attempts', 0);
    }

    /**
     * Keeps a try for the question that came to nothing, with the tokens it measured, and gives its id.
     *
     * @param  DisposableAttemptLog  $log
     * @param  string  $requestKey
     * @param  string  $accountId
     * @param  Option<int>  $usedTokens
     * @return string
     */
    private function settledTry(
        DisposableAttemptLog $log,
        string $requestKey,
        string $accountId,
        Option $usedTokens,
    ): string {
        $id = $log->start($requestKey, 1, $accountId)->get();

        $log->settle($id, PromptAnswer::failed(PromptFailure::NoAnswer, $usedTokens));

        return $id;
    }
}
