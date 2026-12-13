<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(RequestFolderAccessCommand::class)]
final class RequestFolderAccessTest extends EngineTestCase
{
    private const string FOLDER = '/srv/work/atlas';

    use SeedsStorage;

    public function test_the_folder_waits_for_access_and_the_server_gets_one_request(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $project = $this->projectIn('');
        $data = RequestFolderAccessData::from(['folder' => self::FOLDER]);

        $this->dispatch(new RequestFolderAccessCommand($project->id, $data));

        $storage = $project->allStorages()->sole();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->status);

        $this->assertSame(implode(' ', [
            'give',
            $storage->id,
            self::FOLDER,
        ])."\n", file_get_contents("{$exports}/asked.list"));
    }
}
