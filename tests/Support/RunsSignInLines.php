<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Runs the script behind the line that takes a sign-in over, in a home folder of the test and with an answer in place
 * of a terminal.
 */
trait RunsSignInLines
{
    /**
     * Writes a file in the home folder, where a program on Linux would.
     */
    private function writeInHome(string $path, string $text): void
    {
        $file = "{$this->homeFolder()}/{$path}";

        File::ensureDirectoryExists(dirname($file));
        File::put($file, $text);
    }

    /**
     * Runs the script with the answer to its question. What it sends is kept in the home folder: the arguments of curl,
     * the header with the code and the body.
     *
     * @param  string  $script
     * @param  string  $answer
     * @param  string  $programs  shell functions in place of programs of the machine
     * @return ProcessResult
     */
    private function runLine(string $script, string $answer = 'y', string $programs = ''): ProcessResult
    {
        $home = $this->homeFolder();

        File::put("{$home}/answer", "{$answer}\n");

        $asked = str_replace(['< /dev/tty', '> /dev/tty'], ["< {$home}/answer", "> {$home}/question"], $script);

        $curl = <<<SH
            curl() {
                printf '%s\\n' "\$@" > {$home}/arguments
                cat <&3 > {$home}/header
                cat > {$home}/body
            }

            SH;

        return $this->runInHome($curl.$programs.PHP_EOL.$asked);
    }

    /**
     * Runs the commands with the home folder of the test as the home of the user.
     */
    private function runInHome(string $commands): ProcessResult
    {
        $environment = ['HOME' => $this->homeFolder(), 'XDG_CONFIG_HOME' => false];

        return Process::env($environment)->input($commands)->run('sh');
    }

    /**
     * What a file of the home folder holds; empty when it is not there.
     */
    private function homeFile(string $name): string
    {
        $file = "{$this->homeFolder()}/{$name}";

        return File::exists($file) ? File::get($file) : '';
    }

    /**
     * The home folder, which is made once and removed with the test.
     */
    private function homeFolder(): string
    {
        $folder = config('journal.tests.home');

        if (is_string($folder)) {
            return $folder;
        }

        $folder = sys_get_temp_dir().'/journal-home-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        config(['journal.tests.home' => $folder]);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        return $folder;
    }
}
