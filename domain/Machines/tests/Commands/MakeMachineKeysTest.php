<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Machines\Commands\MakeMachineKeys\MakeMachineKeysCommand;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Support\MachineKeyMaker;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\FakeSecretStorage;

#[TestSubject(MakeMachineKeysCommand::class)]
final class MakeMachineKeysTest extends EngineTestCase
{
    public function test_the_keys_are_made_once_and_only_their_sealed_halves_are_kept(): void
    {
        $secrets = new FakeSecretStorage();

        $this->app->instance(SecretStorage::class, $secrets);

        $this->dispatch(new MakeMachineKeysCommand());
        $this->dispatch(new MakeMachineKeysCommand());

        $keys = MachineKeys::query()->sole();
        $journal = $secrets->open($keys->journal_key_reference, MachineKeys::secretOwner());
        $order = base64_decode($secrets->open($keys->order_key_reference, MachineKeys::secretOwner()), true);
        $public = openssl_pkey_get_details(openssl_pkey_get_private($journal))['key'];
        $spki = base64_decode(preg_replace('/-----[A-Z ]+-----|\s/', '', $public), true);
        $row = (array) DB::table('machine_keys')->sole();

        $this->assertSame(2, $secrets->count());
        $this->assertSame(hash('sha256', $spki), $keys->journal_key_digest);
        $this->assertSame(MachineKeyMaker::digestOf(substr($spki, -32)), $keys->journal_key_digest);
        $this->assertSame(sodium_crypto_sign_publickey_from_secretkey($order), base64_decode($keys->order_key, true));
        $this->assertStringNotContainsString('PRIVATE KEY', implode(' ', $row));
        $this->assertArrayNotHasKey('order_key', $keys->toArray());
    }
}
