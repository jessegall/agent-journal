<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Http\Controllers\UndoIntegrationVersionController;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UndoIntegrationVersionController::class)]
final class UndoIntegrationVersionControllerTest extends EngineTestCase
{
    use SeedsServices;

    public function test_undo_brings_the_version_before_back_as_a_new_one_with_the_key_it_has(): void
    {
        $account = $this->changedAccount();
        $reference = $account->secret_reference->get();
        $first = $this->serviceOf($account)->definitionAt(1)->get();

        $this->undo($account, 2)->assertSessionHasNoErrors();

        $restored = $account->fresh();
        $newest = $this->serviceOf($restored)->versions()->newestNumberFirst()->firstOrFail();

        $this->assertSame(3, $this->serviceOf($restored)->version);
        $this->assertSame(1, $newest->restored_number->get());
        $this->assertSame($reference, $restored->secret_reference->get());

        $this->assertSame(
            array_column($first->actions, 'key'),
            array_column($this->serviceOf($restored)->definition->actions, 'key'),
        );

        $this->undo($restored, 3)->assertSessionHasNoErrors();

        $this->assertTrue(
            $this->serviceOf($account)->definitionAt(4)->get()->actions[1]->readsAs($this->serviceOf($account)->definitionAt(2)->get()->actions[1]),
        );
    }

    public function test_a_version_that_is_not_the_newest_and_the_first_one_stay(): void
    {
        $account = $this->changedAccount();

        $this->withExceptionHandling();

        $this->undo($account, 1)->assertSessionHasErrors();
        $this->undo($this->weatherAccount($this->actor()), 1)->assertSessionHasErrors();

        $this->assertSame(2, $this->serviceOf($account)->version);
    }

    public function test_only_the_owner_undoes(): void
    {
        $account = $this->changedAccount();

        $this->withExceptionHandling();

        $this->actingAs($this->newActor());

        $this->undo($account, 2)->assertNotFound();

        $this->assertSame(2, $this->serviceOf($account)->version);
    }

    /**
     * The user's weather service after its alert changed.
     */
    private function changedAccount(): IntegrationAccount
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $draft = $this->draftWithChangedAlert($account)->keepingSignInOf($this->serviceOf($account)->definition);

        $this->replaceService($account, $draft);

        return $account->fresh();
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
