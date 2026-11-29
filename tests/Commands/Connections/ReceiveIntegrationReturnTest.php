<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Accounts\Enums\CommandEntry;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\PassIntegrationContinue\PassIntegrationContinueCommand;
use App\Connections\Integrations\Commands\ReceiveIntegrationReturn\ReceiveIntegrationReturnCommand;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Values\AttemptCookie;
use App\Connections\Integrations\Values\ProviderAnswer;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A provider's return counts only with the attempt's state and cookie; a refusal ends the attempt refused.
 */
#[TestsCommand(ReceiveIntegrationReturnCommand::class)]
final class ReceiveIntegrationReturnTest extends TestCase
{
    use ArrangesOwnersConnects;
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arrangeConnects();
    }

    protected function tearDown(): void
    {
        $this->forgetConnects();

        parent::tearDown();
    }

    public function test_a_refusal_with_the_attempt_s_state_and_cookie_ends_it_refused(): void
    {
        [$continue, $cookie] = $this->connectToContinue('01jrequest0000000000000001');
        $cookies = AttemptCookie::listOf([$cookie->getName() => $cookie->getValue()]);
        $consent = $this->journal->runAsJournal(CommandEntry::IntegrationCallback, self::CALLBACK_ENTRY, new PassIntegrationContinueCommand($continue, $cookies));
        parse_str((string) parse_url($consent, PHP_URL_QUERY), $sent);
        $refusal = new ProviderAnswer((string) $sent['state'], '', 'access_denied');

        $this->journal->assertRefused(IntegrationAttemptRefused::class, fn () => $this->receive($refusal, []));
        $this->assertSame(AttemptPhase::Refused, $this->receive($refusal, $cookies));
    }

    /**
     * @param  list<AttemptCookie>  $cookies
     */
    private function receive(ProviderAnswer $answer, array $cookies): AttemptPhase
    {
        $command = new ReceiveIntegrationReturnCommand('gitlab', 'authorization', $answer, $cookies);

        return $this->journal->runAsJournal(CommandEntry::IntegrationCallback, self::CALLBACK_ENTRY, $command);
    }
}
