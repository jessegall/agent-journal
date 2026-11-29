<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Accounts\Enums\CommandEntry;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\PassIntegrationContinue\PassIntegrationContinueCommand;
use App\Connections\Integrations\Values\AttemptCookie;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A browser goes on to the provider's consent only with its own attempt's cookie.
 */
#[TestsCommand(PassIntegrationContinueCommand::class)]
final class PassIntegrationContinueTest extends TestCase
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

    public function test_only_the_attempt_s_own_cookie_opens_the_consent(): void
    {
        [$continue, $cookie] = $this->connectToContinue('01jrequest0000000000000001');
        $stranger = new PassIntegrationContinueCommand($continue, AttemptCookie::listOf([$cookie->getName() => 'another browser']));
        $own = new PassIntegrationContinueCommand($continue, AttemptCookie::listOf([$cookie->getName() => $cookie->getValue()]));

        $this->journal->assertRefused(
            IntegrationAttemptRefused::class,
            fn () => $this->journal->runAsJournal(CommandEntry::IntegrationCallback, self::CALLBACK_ENTRY, $stranger),
        );
        $consent = $this->journal->runAsJournal(CommandEntry::IntegrationCallback, self::CALLBACK_ENTRY, $own);

        $this->assertStringStartsWith('https://gitlab.com/oauth/authorize?', $consent);
    }
}
