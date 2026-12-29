<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Support;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Machines\Data\ProgramChoiceData;
use Domain\Machines\Data\YesData;
use Domain\Machines\Dto\MadeMachineKeys;
use Domain\Machines\Enums\SignedRequest;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Support\OrderKey;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\FakeSecretStorage;

#[TestSubject(OrderKey::class)]
#[WritesRecords('The order key of the fixture is made from a seed for the test alone, which no command takes.')]
final class OrderKeyTest extends EngineTestCase
{
    use ReadsSignedFixture;

    public function test_it_signs_byte_for_byte_what_the_program_reads(): void
    {
        $fixture = $this->signedFixture();

        $this->keepOrderKeyOfTheTest();

        $values = [$fixture['machine'], $fixture['meeting']];
        $key = $this->app->make(OrderKey::class);
        $yes = new YesData(...$values, key: $fixture['machine_key_digest'], signedAt: $fixture['signed_at']);
        $choice = new ProgramChoiceData(
            ...$values,
            version: $fixture['version'],
            list: $fixture['list_digest'],
            signedAt: $fixture['signed_at'],
        );

        $this->assertSame($fixture['yes'], $key->sign(SignedRequest::Yes, $yes)->body());
        $this->assertSame(
            $fixture['program'],
            $key->sign(SignedRequest::Program, $choice)->bodyCarrying('the program, its seal and newer keys'),
        );
    }

    /**
     * Keeps the order key the fixture was signed with, made from the seed its note names.
     */
    private function keepOrderKeyOfTheTest(): void
    {
        $secrets = new FakeSecretStorage();
        $seed = hash('sha256', 'the order key made for this test alone', true);
        $pair = sodium_crypto_sign_seed_keypair($seed);
        $secret = base64_encode(sodium_crypto_sign_secretkey($pair));
        $reference = $secrets->seal($secret, MachineKeys::secretOwner());
        $public = base64_encode(sodium_crypto_sign_publickey($pair));

        $this->app->instance(SecretStorage::class, $secrets);

        MachineKeys::create(new MadeMachineKeys('journal-key', str_repeat('0', 64), $reference, $public));
    }
}
