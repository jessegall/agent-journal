<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\DeleteRepositoryGrant\DeleteRepositoryGrantCommand;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteRepositoryGrantCommand::class)]
final class DeleteRepositoryGrantTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_only_the_user_of_the_account_takes_back_what_they_gave(): void
    {
        $address = RepositoryAddress::on('github.com', 'acme/shop')->get();
        $grant = $this->seedAsCommand(fn () => RepositoryGrant::create($this->account, $address));
        $stop = ReaderActionAddress::of(DeleteRepositoryGrantCommand::class, $grant->id);

        $this->withExceptionHandling()->actingAs($this->bob)->post($stop)->assertNotFound();
        $this->assertTrue(RepositoryGrant::query()->exists());

        $this->actingAs($this->ada)->post($stop)->assertRedirect();
        $this->assertFalse(RepositoryGrant::query()->exists());
    }
}
