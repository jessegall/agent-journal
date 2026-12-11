<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[Tests(DeleteIntegrationAccountController::class)]
final class DeleteIntegrationAccountControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_post_disconnects_the_account_and_goes_to_the_list(): void
    {
        $account = $this->waitingAccount($this->actor());

        $response = $this->post("/integrations/{$account->id}/remove");

        $response->assertRedirect('/integrations')->assertInertiaFlash('notice', $account->disconnectedNotice());
        $this->assertDatabaseMissing('integration_accounts', ['id' => $account->id]);
    }
}
