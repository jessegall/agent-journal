<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Routes;

use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Controllers\Accounts\DeleteAccountController;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAccountController::class)]
final class DeleteAccountControllerTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_its_owner_removes_the_account(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->from('/accounts')->post(
            ReaderActionAddress::of(DeleteAccountCommand::class, $accountId),
            ['label' => 'Home'],
        )
            ->assertRedirect('/accounts');

        $this->assertDatabaseMissing('accounts', ['id' => $accountId]);
    }

    public function test_nobody_else_changes_the_account(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->withExceptionHandling();

        $this->actingAs($this->newActor())
            ->post(ReaderActionAddress::of(DeleteAccountCommand::class, $accountId), ['label' => 'Home'])
            ->assertNotFound();

        $this->assertDatabaseHas('accounts', ['id' => $accountId]);
    }
}
