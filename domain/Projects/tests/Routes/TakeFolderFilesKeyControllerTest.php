<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\TakeFolderFilesKeyController;
use Domain\Projects\Tests\Support\PostsWithFolderKey;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeFolderFilesKeyController::class)]
final class TakeFolderFilesKeyControllerTest extends EngineTestCase
{
    use PostsWithFolderKey;

    private const string ADDRESS = '/projects/link/files?folder=0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    public function test_a_folder_no_program_was_started_for_gets_no_key(): void
    {
        [$project, $code] = $this->waitingProjectWithoutFolder($this->actor());

        $this->sendReport($project, $code);

        $folderKey = $this->linkOf($project)->key()->get();

        $this->postWith($folderKey, self::ADDRESS)->assertNotFound();
        $this->postWith($folderKey, '/projects/link/files')->assertInvalid(['folder']);
    }

    public function test_a_key_no_folder_holds_is_refused(): void
    {
        $this->postWith(str_repeat('0', 64), self::ADDRESS)->assertUnauthorized();
    }
}
