<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Http\Projects\TerminalBundle;
use App\Deprecated\Projects\Commands\RemoveProject\RemoveProjectCommand;
use App\Deprecated\Projects\Models\HostMachineFolder;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A linked folder's stub asks which launcher bundle is served, signed in with its folder key; a key the journal does
 * not know, or the key of a removed folder, is refused.
 */
#[TestsRoute('GET', 'terminal.bundle')]
final class TerminalBundleVersionControllerBundleGetTest extends RouteEntryTestCase
{
    private const string FOLDER_KEY = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    private HostMachineFolder $folder;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $this->folder = $journal->owner()->linkedFolder('/Users/lee/shop', 'lees-mac', self::FOLDER_KEY);

        return RouteCall::as(Caller::Public)->headers(['Authorization' => 'Bearer '.self::FOLDER_KEY]);
    }

    public function test_the_stub_reads_the_served_bundles_version_and_digest(): void
    {
        $call = $this->arrange($this->journal);

        $response = $this->send($call, Caller::Public)->assertOk();

        $this->assertSame($this->app->make(TerminalBundle::class)->version()->toArray(), $response->json());
    }

    public function test_an_unknown_or_removed_folders_key_is_refused(): void
    {
        $call = $this->arrange($this->journal);
        $stranger = RouteCall::as(Caller::Public)->headers(['Authorization' => 'Bearer '.str_repeat('f', 64)]);

        $this->send($stranger, Caller::Public)->assertUnauthorized();

        $this->journal->asOwner(new RemoveProjectCommand($this->folder->project_id));
        $this->send($call, Caller::Public)->assertUnauthorized();
    }
}
