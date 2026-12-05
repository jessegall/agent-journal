<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Machinery;

use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Domain\Integrations\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

#[TestsMachinery(IntegrationCredentialStore::class)]
final class IntegrationCredentialStoreTest extends TestCase
{
    use RefreshHookDatabase;

    private const string TOKEN = 'gho_sealedtoken';

    public function test_a_sealed_token_opens_for_its_owner_and_its_file_never_holds_it_plainly(): void
    {
        $owner = $this->journal->owner()->actorCalled('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);

        $reference = $store->seal($owner, IntegrationProvider::Github, self::TOKEN);

        $this->assertSame(self::TOKEN, $store->open($reference, $owner, IntegrationProvider::Github));
        $file = $this->journal->service(Files::class)->read(FilePath::in(RootFolder::IntegrationCredentials, $reference));
        $this->assertStringNotContainsString(self::TOKEN, $file);
    }

    public function test_a_sealed_token_does_not_open_for_another_owner_and_is_gone_once_erased(): void
    {
        $journal = $this->journal->user('Colleague')->owner();
        $owner = $journal->actorCalled('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);
        $reference = $store->seal($owner, IntegrationProvider::Github, self::TOKEN);
        $colleague = $journal->actorCalled('Colleague');

        $this->assertThrows(fn () => $store->open($reference, $colleague, IntegrationProvider::Github), CredentialUnreadable::class);

        $store->erase($reference);
        $this->assertThrows(fn () => $store->open($reference, $owner, IntegrationProvider::Github), CredentialUnreadable::class);
    }
}
