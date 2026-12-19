<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\CredentialServiceClient;
use App\Engine\Secrets\Exceptions\SecretKeyMissing;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Engine\Secrets\SealedFileStorage;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Override;

#[EngineTest(SecretStorage::class)]
final class SecretStorageTest extends EngineTestCase
{
    private const string OWNER = 'actor-one|github';

    private const string FAKE_SECRET = 'fake-secret-for-tests';

    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/secrets-'.uniqid());

        config(['journal.secrets.folder' => $this->folder]);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_sealed_secret_opens_for_its_owner_and_is_not_on_disk_in_the_clear(): void
    {
        $store = $this->app->make(SealedFileStorage::class);

        $reference = $store->seal(self::FAKE_SECRET, self::OWNER);

        $this->assertSame(self::FAKE_SECRET, $store->open($reference, self::OWNER));
        $this->assertStringNotContainsString(self::FAKE_SECRET, (string) file_get_contents("{$this->folder}/{$reference}"));
        $this->assertSame('0600', substr(sprintf('%o', fileperms("{$this->folder}/{$reference}")), -4));
    }

    public function test_a_secret_does_not_open_for_another_owner(): void
    {
        $store = $this->app->make(SealedFileStorage::class);
        $reference = $store->seal(self::FAKE_SECRET, self::OWNER);

        $this->assertThrows(fn () => $store->open($reference, 'actor-two|github'), SecretUnreadable::class);
    }

    public function test_an_erased_secret_no_longer_opens_and_erasing_twice_is_fine(): void
    {
        $store = $this->app->make(SealedFileStorage::class);
        $reference = $store->seal(self::FAKE_SECRET, self::OWNER);

        $store->erase($reference);
        $store->erase($reference);

        $this->assertThrows(fn () => $store->open($reference, self::OWNER), SecretUnreadable::class);
    }

    public function test_a_secret_the_disk_did_not_keep_whole_is_refused_and_leaves_no_file(): void
    {
        $this->app->instance(Filesystem::class, new class extends Filesystem
        {
            /**
             * {@inheritDoc}
             */
            #[Override]
            public function put($path, $contents, $lock = false): int
            {
                parent::put($path, $contents, $lock);

                return 1;
            }
        });

        $store = $this->app->make(SealedFileStorage::class);

        $this->assertThrows(fn () => $store->seal(self::FAKE_SECRET, self::OWNER), SecretServiceUnreachable::class);
        $this->assertSame([], glob("{$this->folder}/*"));
    }

    public function test_a_secret_whose_file_cannot_be_deleted_is_not_called_erased(): void
    {
        $store = $this->app->make(SealedFileStorage::class);
        $reference = $store->seal(self::FAKE_SECRET, self::OWNER);

        $this->app->instance(Filesystem::class, new class extends Filesystem
        {
            /**
             * {@inheritDoc}
             *
             * @param  string|list<string>  $paths
             * @return bool
             */
            #[Override]
            public function delete($paths): bool
            {
                return false;
            }
        });

        $stuck = $this->app->make(SealedFileStorage::class);

        $this->assertThrows(fn () => $stuck->erase($reference), SecretServiceUnreachable::class);
    }

    public function test_a_missing_key_refuses_to_seal(): void
    {
        config(['journal.secrets.key' => 'not-a-key']);

        $store = $this->app->make(SealedFileStorage::class);

        $this->assertThrows(fn () => $store->seal(self::FAKE_SECRET, self::OWNER), SecretKeyMissing::class);
    }

    public function test_the_container_returns_the_three_operations(): void
    {
        $sealed = $this->postJson('credentials/seal', [
            'secret' => self::FAKE_SECRET,
            'owner' => self::OWNER,
        ])->assertOk();

        $reference = $sealed->json('reference');

        $this->postJson('credentials/open', [
            'reference' => $reference,
            'owner' => self::OWNER,
        ])
            ->assertOk()
            ->assertJson(['secret' => self::FAKE_SECRET]);

        $this->postJson('credentials/open', [
            'reference' => $reference,
            'owner' => 'actor-two|github',
        ])
            ->assertStatus(422)
            ->assertHeader(CredentialServiceClient::REFUSAL_HEADER, CredentialServiceClient::UNREADABLE);

        $this->postJson('credentials/erase', ['reference' => $reference])->assertNoContent();
    }

    public function test_the_container_refuses_a_reference_that_is_not_one_it_made(): void
    {
        $this->withExceptionHandling();

        $this->postJson('credentials/erase', ['reference' => '../../etc/passwd'])->assertUnprocessable();
    }

    public function test_the_client_posts_to_the_container_socket_and_reads_its_returns(): void
    {
        Http::fake([
            'credentials/seal' => Http::response(['reference' => 'k2-00000000000000000000000001']),
            'credentials/open' => Http::response(['secret' => self::FAKE_SECRET]),
            'credentials/erase' => Http::response(null, 204),
        ]);

        $client = $this->app->make(CredentialServiceClient::class);

        $reference = $client->seal(self::FAKE_SECRET, self::OWNER);

        $this->assertSame('k2-00000000000000000000000001', $reference);
        $this->assertSame(self::FAKE_SECRET, $client->open($reference, self::OWNER));

        $client->erase($reference);

        Http::assertSentCount(3);
    }

    public function test_the_client_reports_a_refused_open_and_an_unreached_container(): void
    {
        Http::fake([
            'credentials/open' => Http::response(null, 422, [
                CredentialServiceClient::REFUSAL_HEADER => CredentialServiceClient::UNREADABLE,
            ]),
            'credentials/erase' => fn () => throw new ConnectionException('no socket'),
        ]);

        $client = $this->app->make(CredentialServiceClient::class);

        $this->assertThrows(fn () => $client->open('k2-00000000000000000000000001', self::OWNER), SecretUnreadable::class);
        $this->assertThrows(fn () => $client->erase('k2-00000000000000000000000001'), SecretServiceUnreachable::class);
    }

    public function test_the_client_refuses_a_bad_reference_an_empty_secret_a_lost_erase_and_a_redirect(): void
    {
        Http::fake([
            'credentials/seal' => Http::response(['reference' => '../elsewhere']),
            'credentials/open' => Http::response(['secret' => '']),
            'credentials/erase' => Http::response(null, 200),
        ]);

        $client = $this->app->make(CredentialServiceClient::class);

        $this->assertThrows(fn () => $client->seal(self::FAKE_SECRET, self::OWNER), SecretServiceUnreachable::class);
        $this->assertThrows(fn () => $client->open('k2-00000000000000000000000001', self::OWNER), SecretServiceUnreachable::class);
        $this->assertThrows(fn () => $client->erase('k2-00000000000000000000000001'), SecretServiceUnreachable::class);
    }

    public function test_the_client_follows_no_redirect(): void
    {
        Http::fake([
            'credentials/seal' => Http::response(null, 302, ['Location' => 'http://elsewhere/take']),
            'elsewhere/*' => Http::response(['reference' => 'k2-00000000000000000000000001']),
        ]);

        $client = $this->app->make(CredentialServiceClient::class);

        $this->assertThrows(fn () => $client->seal(self::FAKE_SECRET, self::OWNER), SecretServiceUnreachable::class);

        Http::assertSentCount(1);
    }
}
