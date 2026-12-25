<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Http\Controllers\ConnectGitServerController;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\PlaysGitServer;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ConnectGitServerController::class)]
final class ConnectGitServerControllerTest extends EngineTestCase
{
    use PlaysGitServer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->playGitServer();
        $this->actor();
    }

    public function test_a_user_connects_a_server_and_sees_the_account(): void
    {
        $response = $this->post(route('integrations.git-servers.store'), ['answers' => $this->answers()]);

        $response->assertRedirect(route('integrations.show', IntegrationAccount::query()->sole()->id));
        $this->get((string) $response->headers->get('Location'))->assertOk();
    }

    public function test_a_wrong_key_stands_at_its_field_and_is_not_repeated(): void
    {
        $this->withExceptionHandling();

        $this->post(route('integrations.git-servers.store'), ['answers' => $this->answers('another-key')])
            ->assertSessionHasErrors('key');

        $this->assertDatabaseCount('integration_accounts', 0);
        $this->assertStringNotContainsString('another-key', json_encode(session()->all(), JSON_THROW_ON_ERROR));
    }

    /**
     * What the user fills in.
     *
     * @return array<string, string>
     */
    private function answers(string $key = self::SERVER_KEY): array
    {
        return [
            'repository' => 'https://'.self::SERVER.'/'.self::WRITABLE,
            'username' => self::SERVER_USER,
            'key' => $key,
        ];
    }
}
