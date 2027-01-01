<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Process\ExecutableFinder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The progress screen's own steps, run for real with made-up programs that are as slow as the test needs.
 */
#[TestSubject('installer/lib/install-progress.sh')]
final class InstallProgressScriptTest extends EngineTestCase
{
    /**
     * A jq that, once told to hold, starts its work only when the test lets it go.
     */
    private const string HELD_JQ = <<<'SHELL'
        #!/bin/sh
        [ -e "$HELD/hold" ] && [ ! -e "$HELD/holding" ] || exec "$REAL_JQ" "$@"
        : > "$HELD/holding"
        while [ ! -e "$HELD/go" ]; do sleep 0.05; done
        status=0
        "$REAL_JQ" "$@" || status=$?
        : > "$HELD/done"
        exit "$status"
        SHELL;

    /**
     * Opens the details, lets a look go by and then prints a line, and waits a few seconds at most for it to show.
     */
    private const string FOLLOWS_THE_LOG = <<<'SHELL'
        . "$1/installer/lib/install-progress.sh"
        print_text() { printf '%s' "$1"; }
        read_setting() { :; }
        write_findings() { printf '%s\n' "$2" > "$1.new" && mv "$1.new" "$1"; }
        DETAILS_FOLDER=$HELD
        echo 'a first line' > "$HELD/progress.log"
        show_details "$HELD/progress"
        until grep -q 'a first line' "$HELD/progress.more"; do sleep 0.05; done
        sleep 1.2
        echo 'a second line' >> "$HELD/progress.log"
        looks=0
        until grep -q 'a second line' "$HELD/progress.more" || [ "$looks" -ge 80 ]; do sleep 0.05; looks=$((looks + 1)); done
        stop_details_feeder "$HELD/progress"
        SHELL;

    /**
     * Stops the details while their jq is held; a pipe nobody reads is an error here, as it is where the fault was seen.
     */
    private const string STOP_IN_THE_MIDDLE = <<<'SHELL'
        trap '' PIPE
        . "$1/installer/lib/install-progress.sh"
        print_text() { printf '%s' "$1"; }
        read_setting() { :; }
        write_findings() { printf '%s\n' "$2" > "$1.new" && mv "$1.new" "$1"; }
        DETAILS_FOLDER=$HELD
        show_details "$HELD/progress"
        : > "$HELD/hold"
        while [ ! -e "$HELD/holding" ]; do sleep 0.05; done
        { sleep 0.3; : > "$HELD/go"; } &
        stop_details_feeder "$HELD/progress"
        hide_details "$HELD/progress"
        while [ ! -e "$HELD/done" ]; do sleep 0.05; done
        wait
        SHELL;

    public function test_a_line_printed_while_the_details_are_open_shows_in_them(): void
    {
        $folder = sys_get_temp_dir().'/install-progress-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $run = Process::env(['HELD' => $folder])->run(['sh', '-c', self::FOLLOWS_THE_LOG, 'sh', base_path()]);

        $this->assertSame('', $run->errorOutput());
        $this->assertStringContainsString('a second line', File::get("{$folder}/progress.more"));

        File::deleteDirectory($folder);
    }

    public function test_details_stopped_in_the_middle_of_a_look_print_nothing_and_write_nothing_after(): void
    {
        $folder = sys_get_temp_dir().'/install-progress-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/bin");
        File::put("{$folder}/bin/jq", self::HELD_JQ);
        File::chmod("{$folder}/bin/jq", 0755);

        $run = Process::env([
            'HELD' => $folder,
            'REAL_JQ' => (string) new ExecutableFinder()->find('jq'),
            'PATH' => "{$folder}/bin:".getenv('PATH'),
        ])->run(['sh', '-c', self::STOP_IN_THE_MIDDLE, 'sh', base_path()]);

        $this->assertSame('', $run->errorOutput());
        $this->assertStringContainsString('"details":null', File::get("{$folder}/progress.more"));

        File::deleteDirectory($folder);
    }
}
