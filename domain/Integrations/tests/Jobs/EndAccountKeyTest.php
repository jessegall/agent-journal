<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Jobs\EndAccountKey;
use Domain\Integrations\Tests\Support\PlaysGitlab;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndAccountKey::class)]
final class EndAccountKeyTest extends EngineTestCase
{
    use PlaysGitlab;

    #[TestWith([true, 1])]
    #[TestWith([false, 0])]
    public function test_gitlab_ends_the_token_only_when_the_user_chose_that(bool $endsKey, int $times): void
    {
        $secrets = $this->fakeSecrets();

        $this->playGitlab();

        $account = $this->gitlabAccount($this->actor());

        $this->dispatch(new DeleteIntegrationAccountCommand($account->id, $endsKey));

        $this->assertCount($times, Http::recorded(self::endsToken(...)));
        $this->assertSame(0, $secrets->count());
        $this->assertDatabaseEmpty('integration_accounts');
    }

    public function test_the_account_and_its_token_go_here_also_when_gitlab_does_not_answer(): void
    {
        $secrets = $this->fakeSecrets();

        $this->playGitlab();

        $account = $this->gitlabAccount($this->actor());
        $this->gitlabEndsNoTokens = true;

        $this->dispatch(new DeleteIntegrationAccountCommand($account->id, true));

        $this->assertCount(1, Http::recorded(self::endsToken(...)));
        $this->assertSame(0, $secrets->count());
        $this->assertDatabaseEmpty('integration_accounts');
    }

    /**
     * Whether the request has GitLab end the token it signs in with.
     */
    private static function endsToken(Request $request): bool
    {
        return $request->method() === 'DELETE'
            && str_ends_with($request->url(), '/api/v4/personal_access_tokens/self');
    }
}
