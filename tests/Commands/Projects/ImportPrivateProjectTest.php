<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Models\Projects\ProjectImport;
use App\Models\Projects\ProjectImportBinding;
use App\Projects\Commands\ImportPrivateProject\ImportPrivateProjectCommand;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner loads a repository through a connected account: one import per key, bound to the account.
 */
#[TestsCommand(ImportPrivateProjectCommand::class)]
final class ImportPrivateProjectTest extends TestCase
{
    use ArrangesOwnersConnects;
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arrangeConnects();
    }

    protected function tearDown(): void
    {
        $this->forgetConnects();

        parent::tearDown();
    }

    public function test_one_key_is_one_import_bound_to_the_account(): void
    {
        $this->journal->enrollContainedHost('Box', [base_path()]);
        $account = $this->ownersAccount();

        $id = $this->journal->asOwner(new ImportPrivateProjectCommand('key-1', 'https://gitlab.com/acme/shop.git', $account->id));
        $again = $this->journal->asOwner(new ImportPrivateProjectCommand('key-1', 'https://gitlab.com/acme/shop.git', $account->id));

        $this->assertSame([$id, 1], [$again, ProjectImport::query()->count()]);
        $this->assertSame($account->id, ProjectImportBinding::findOfImport($id)[0]->integration_account_id);
    }
}
