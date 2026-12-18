<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Support\IntegrationSecretReader;

#[Tests(IntegrationSecretReader::class)]
final class IntegrationSecretReaderTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_sealed_token_opens_for_its_owner(): void
    {
        $secrets = $this->fakeSecrets();
        $reference = $secrets->seal('a-token', 'owner');

        $this->assertSame('a-token', $this->app->make(IntegrationSecretReader::class)->open($reference, 'owner'));
    }

    public function test_a_token_that_cannot_be_read_asks_to_connect_again(): void
    {
        $this->fakeSecrets();

        try {
            $this->app->make(IntegrationSecretReader::class)->open('k1-00000000000000000000000000', 'owner');

            $this->fail('The token opened.');
        } catch (IntegrationAccountRefused $refused) {
            $this->assertSame('integration.reconnect', $refused->refusal);
        }
    }
}
