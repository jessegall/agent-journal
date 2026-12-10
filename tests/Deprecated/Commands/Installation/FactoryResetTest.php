<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Installation;

use App\Deprecated\Installation\Commands\FactoryReset\FactoryResetCommand;
use App\Deprecated\Installation\FactoryResetAccountFile;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Contracts\Session\Session;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(FactoryResetCommand::class)]
final class FactoryResetTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    public function test_a_reset_seals_only_the_owner_account_and_active_browser_session(): void
    {
        $this->useTemporaryFolderFor(RootFolder::Project);
        $owner = $this->journal->owner()->ownerUser();
        $session = $this->app->make(Session::class);
        $session->start();
        $session->put('unrelated', 'discarded');

        $this->journal->asOwner(new FactoryResetCommand());

        $files = $this->app->make(FileService::class);
        $request = FilePath::in(RootFolder::Project, config()->string('journal.installation.factory_reset'));
        $account = FilePath::in(RootFolder::Project, config()->string('journal.installation.factory_reset_account'));
        $this->assertStringNotContainsString($owner->email, $files->read($request));
        $this->assertStringNotContainsString($owner->getAuthPassword(), $files->read($request));
        $files->move($request, $account);

        $saved = $this->app->make(FactoryResetAccountFile::class)->awaitingRestoration()->get();
        $this->assertSame($owner->id, $saved->userId);
        $this->assertSame($owner->email, $saved->email);
        $this->assertSame($owner->getAuthPassword(), $saved->passwordHash);
        $this->assertSame($session->getId(), $saved->sessionId);
        $this->assertSame($session->token(), $saved->csrfToken);
    }
}
