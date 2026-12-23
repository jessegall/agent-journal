<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

#[ScriptTest('.docker/dev/watch-relation-api.sh')]
final class RelationWatcherScriptTest extends EngineTestCase
{
    public function test_the_traits_are_made_anew_after_an_edit_and_not_for_models_as_committed(): void
    {
        $folder = sys_get_temp_dir().'/relation-watcher-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/bin");

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        File::put("{$folder}/bin/php", "#!/bin/sh\nprintf '%s\\n' \"\$*\" >> \"{$folder}/calls\"\nexit 1\n");
        File::chmod("{$folder}/bin/php", 0755);
        File::put("{$folder}/walk.sh", $this->walk());

        $result = Process::path($folder)
            ->env(['PATH' => "{$folder}/bin:".getenv('PATH'), 'RELATION_POLL_SECONDS' => '0.1', 'RELATION_QUIET_SECONDS' => '0.1'])
            ->run(['sh', "{$folder}/walk.sh", base_path('.docker/dev/watch-relation-api.sh')]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("before edit 0\nafter edit 1\nafter commit 1\n", $result->output());
    }

    /**
     * Commits a model, runs the watcher, edits the model and commits one more change, and counts the runs of the tool
     * after each; the tool fails, which never makes it start over.
     */
    private function walk(): string
    {
        return <<<'SHELL'
            count() { cat calls 2> /dev/null | wc -l | tr -d ' '; }
            commit() { git add app && git -c user.name=Ada -c user.email=ada@example.com commit --quiet -m "$1"; }
            mkdir -p app/Chat/Models && echo one > app/Chat/Models/Chat.php
            git init --quiet . && commit first
            sh "$1" & watcher=$!
            sleep 0.6; echo "before edit $(count)"
            echo two > app/Chat/Models/Chat.php
            tries=0; while [ "$(count)" = 0 ] && [ "$tries" -lt 50 ]; do sleep 0.1; tries=$((tries + 1)); done
            sleep 0.5; echo "after edit $(count)"
            echo three > app/Chat/Models/Other.php && commit second
            sleep 0.6; echo "after commit $(count)"
            kill "$watcher"
            SHELL;
    }
}
