<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Controllers\CreateRepositoryImportController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;

#[Tests(CreateRepositoryImportController::class)]
final class CreateRepositoryImportControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_post_starts_cloning_the_repository_and_goes_back(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $account = $this->connectedAccount($this->actor());

        $response = $this->from("/integrations/{$account->id}")
            ->post("/integrations/{$account->id}/imports", ['repository' => self::READABLE_REPOSITORY]);

        $response->assertRedirect("/integrations/{$account->id}");
        $this->assertDatabaseHas('repository_imports', ['account_id' => $account->id, 'repository' => self::READABLE_REPOSITORY]);
    }
}
