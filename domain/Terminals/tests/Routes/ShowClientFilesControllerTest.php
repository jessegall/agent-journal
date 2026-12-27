<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Controllers\ShowClientFilesController;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowClientFilesController::class)]
final class ShowClientFilesControllerTest extends EngineTestCase
{
    use LinksFolders;
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-of-the-driver-in-the-terminal';

    public function test_a_terminal_reads_every_file_of_the_client_as_its_digest_counts_them(): void
    {
        $this->startedChat(self::TOKEN);

        $files = $this->withToken(self::TOKEN)->getJson(route('terminals.run.client-files'))->assertOk()->json('files');

        ksort($files, SORT_STRING);

        $this->assertSame(File::get(base_path('domain/Terminals/resources/terminal/launcher.sh')), $files['launcher.sh']);
        $this->assertSame($this->app->make(TerminalBundle::class)->digest(), hash('sha256', implode('', $files)));
    }

    public function test_a_linked_folder_reads_them_too_and_nobody_else_does(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withToken($key)->getJson(route('terminals.client.files'))->assertOk();

        $this->withExceptionHandling();

        $this->withToken('not-a-key')->getJson(route('terminals.client.files'))->assertUnauthorized();
        $this->withToken('not-a-key')->getJson(route('terminals.run.client-files'))->assertUnauthorized();
    }
}
