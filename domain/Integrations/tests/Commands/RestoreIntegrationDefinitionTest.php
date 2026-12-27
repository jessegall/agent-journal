<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Integrations\Commands\RestoreIntegrationDefinition\RestoreIntegrationDefinitionCommand;
use Domain\Integrations\Data\RestoreIntegrationDefinitionData;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RestoreIntegrationDefinitionCommand::class)]
final class RestoreIntegrationDefinitionTest extends EngineTestCase
{
    use SeedsServices;

    public function test_a_version_at_another_address_asks_the_key_again(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $moved = $this->weatherSpecification(['servers' => [['url' => self::MOVED_URL]]]);

        $this->replaceService($account, $this->weatherDraft($moved, new Some($account)));

        $drafts = $this->drafts();

        $this->undo($account->fresh(), 2)->assertSessionHasNoErrors();

        $this->assertSame(2, $this->serviceOf($account)->version);

        $draft = $drafts->get($this->openedDialogRecord());

        $this->assertSame(self::WEATHER_URL, $draft->destination());
        $this->assertTrue($draft->signIn->isEmpty());

        $signedIn = $draft->withSignIn($draft->reading->signIns[0]->key, $this->weatherSignIn());

        $this->replaceService($account, $signedIn);

        $this->assertSame(1, $this->serviceOf($account)->versions()->newestNumberFirst()->firstOrFail()->restored_number->get());

        $this->replaceService($account, $this->weatherDraft($moved, new Some($account->fresh())));

        $this->assertThrows(
            fn () => $this->dispatch(new RestoreIntegrationDefinitionCommand(
                $this->serviceOf($account)->id,
                RestoreIntegrationDefinitionData::new(4),
            )),
            ServiceDraftRefused::class,
        );
    }

    /**
     * Presses Undo on the version.
     *
     * @param  IntegrationAccount  $account
     * @param  int  $version
     * @return TestResponse<Response>
     */
    private function undo(IntegrationAccount $account, int $version): TestResponse
    {
        return $this->post(route('integrations.versions.undo', [
            'integration' => $account->id,
            'version' => $version,
        ]));
    }
}
