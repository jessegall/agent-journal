<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A folder's command reports the folder's real path, and its computer's name when that is not the journal's, with its
 * one-time code as a bearer, with no session.
 */
#[TestsRoute('POST', 'connections.projects.folder-reports')]
final class RecordProjectExportPathControllerProjectsFolderReportsPostTest extends RouteEntryTestCase
{
    private const string FOLDER_KEY = '00112233445566778899aabbccddeeff00112233445566778899aabbccddeeff';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $keyDigest = $this->app->make(OneTimeCode::class)->digestOf(self::FOLDER_KEY);

        return RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer one-time-code'])
            ->payload(['path' => '/home/lee/my shop', 'machine' => 'lees-mac', 'folder_key' => self::FOLDER_KEY])
            ->expects(RecordProjectExportPathCommand::class, [
                'path' => '/home/lee/my shop',
                'hostMachineName' => 'lees-mac',
                'folderKeyDigest' => $keyDigest,
            ]);
    }

    public function test_a_host_machines_report_without_a_folder_key_is_refused(): void
    {
        $this->journal->recordCommands();
        $call = RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer one-time-code'])
            ->payload(['path' => '/home/lee/shop', 'machine' => 'lees-mac']);

        $this->send($call, Caller::Public)->assertJsonValidationErrors('folder_key');

        $this->journal->assertNothingDispatched();
    }
}
