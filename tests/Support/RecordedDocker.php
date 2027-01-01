<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Options\Option;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Exception\ProcessSignaledException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\Support\Dto\RecordedCall;
use Tests\Support\Exceptions\RecordedCallMissing;
use Tests\Support\LeftPrograms\LeftPrograms;

/**
 * A fake docker program on the PATH of a shell script that responds from a real, sanitized recording, keeps every call,
 * and fails a call the recording does not hold with exit code 99; a test may also cut the script off at a call.
 */
final class RecordedDocker
{
    /**
     * The programs a script may use besides docker, found on the real PATH and linked into the fake one.
     */
    private const array TOOLS = [
        'awk',
        'base64',
        'basename',
        'cat',
        'chmod',
        'cksum',
        'cp',
        'curl',
        'cut',
        'date',
        'dd',
        'df',
        'dirname',
        'env',
        'find',
        'getent',
        'grep',
        'gzip',
        'head',
        'hostname',
        'iconv',
        'id',
        'jq',
        'kill',
        'ln',
        'ls',
        'mkdir',
        'mkfifo',
        'mktemp',
        'mv',
        'nice',
        'nproc',
        'od',
        'openssl',
        'pgrep',
        'readlink',
        'rm',
        'rmdir',
        'script',
        'sed',
        'seq',
        'sh',
        'sha256sum',
        'shasum',
        'sleep',
        'sort',
        'stat',
        'stty',
        'tail',
        'tar',
        'tee',
        'touch',
        'tr',
        'uname',
        'uniq',
        'wc',
    ];

    /**
     * The exit code of a script a cut killed, as a shell reports a process ended by SIGKILL.
     */
    private const int CUT_EXIT_CODE = 137;

    /**
     * The start of the name of each world's folder.
     */
    private const string HOME_PREFIX = 'journal-recorded-docker-';

    /**
     * The seconds after which a folder counts as left behind, as no test takes that long.
     */
    private const int LEFT_AFTER_SECONDS = 3600;

    private string $state;

    private string $bin;

    private Filesystem $files;

    private int $recorded = 0;

    private function __construct(public readonly string $home)
    {
        $this->state = $home.'/docker-state';
        $this->bin = $home.'/bin';
        $this->files = new Filesystem();

        mkdir($this->state.'/answers', 0777, true);
        mkdir($this->bin, 0777, true);

        file_put_contents($this->state.'/owner.pid', (string) getmypid());

        // A test may break off, or make a world it never stops.
        register_shutdown_function($this->stop(...));

        $this->linkTools();

        file_put_contents(
            $this->state.'/router.php',
            "<?php\nhttp_response_code(\$_SERVER['REQUEST_URI'] === '/up' ? 200 : 404);\n",
        );
    }

    /**
     * A shell script's world where docker answers as the recording file says.
     */
    public static function fromFile(string $path): self
    {
        return self::fromFiles([$path]);
    }

    /**
     * A world whose docker answers from several recordings; the first recorded call with the same arguments wins, so
     * a recording that changes an answer comes before the ones it changes.
     *
     * @param  list<string>  $paths
     * @return self
     */
    public static function fromFiles(array $paths): self
    {
        $docker = new self(self::makeHome());

        $docker->installDocker();

        foreach ($paths as $path) {
            $docker->record($docker->recordingIn($path));
        }

        return $docker;
    }

    /**
     * A shell script's world with no docker program at all.
     */
    public static function missing(): self
    {
        return new self(self::makeHome());
    }

    /**
     * Puts a program of the test's own on this world's PATH, such as a systemctl that only notes its calls.
     */
    public function addExecutable(string $name, string $script): void
    {
        // A name that links to the machine's own program is unlinked first, or the script would be written over that program.
        $this->files->delete($this->bin.'/'.$name);

        $this->files->put($this->bin.'/'.$name, $script);

        $this->files->chmod($this->bin.'/'.$name, 0755);
    }

    /**
     * Puts a program on this world's PATH that answers from the recording as docker does, each recorded call's first
     * argument being the program's name, such as kubectl or helm.
     */
    public function addRecordedExecutable(string $name, string $path): void
    {
        $this->files->copy(__DIR__.'/Docker/fake-docker.sh', $this->bin.'/'.$name);

        $this->files->chmod($this->bin.'/'.$name, 0755);

        $this->record($this->recordingIn($path));
    }

    /**
     * Takes a tool off this world's PATH, as on a machine that lacks it.
     */
    public function removeTool(string $tool): void
    {
        $this->files->delete($this->bin.'/'.$tool);
    }

    /**
     * Notes each program a script starts, and lets time pass only as it sleeps for up to ten seconds, which returns at once.
     * Those of sixty such seconds, from the fifth on, are kept as the unchanged minute, after which the given code runs.
     */
    public function countPrograms(string $afterTheMinute): void
    {
        $real = $this->home.'/real-bin';

        $this->files->ensureDirectoryExists($real);
        $this->files->put($this->home.'/after-the-minute', $afterTheMinute);
        $this->files->put($this->home.'/ticks', "0\n");

        foreach (scandir($this->bin) as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            rename("{$this->bin}/{$name}", "{$real}/{$name}");

            $path = $name === 'sh' || $name === 'env' ? '' : "PATH='{$real}' ";

            $this->addExecutable($name, "#!/bin/sh\necho {$name} >> \"\$HOME/programs\"\n{$path}exec '{$real}/{$name}' \"\$@\"\n");
        }

        $clock = (string) time();

        $this->addExecutable('date', "#!/bin/sh\necho date >> \"\$HOME/programs\"\n"
            ."[ \"\$*\" != +%s ] || { read -r ticks < \"\$HOME/ticks\"; echo \$(({$clock} + ticks)); exit; }\n"
            ."exec '{$real}/date' \"\$@\"\n");

        // A command that is limited in time is timed by a longer sleep, which is real and not counted.
        $this->addExecutable('sleep', <<<SH
            #!/bin/sh
            case \$1 in [0-9] | 10) ;; *) exec '{$real}/sleep' "\$@" ;; esac
            echo sleep >> "\$HOME/programs"
            read -r before < "\$HOME/ticks"
            ticks=\$((before + \$1))
            echo "\$ticks" > "\$HOME/ticks"
            [ "\$before" -ge 5 ] || [ "\$ticks" -lt 5 ] || : > "\$HOME/programs"
            [ "\$before" -ge 65 ] || [ "\$ticks" -lt 65 ] || { '{$real}/cp' "\$HOME/programs" "\$HOME/minute"; PATH='{$real}' '{$real}/sh' "\$HOME/after-the-minute"; }
            SH);

        // How often it starts depends on how far that timer came when it is stopped.
        $this->addExecutable('pgrep', "#!/bin/sh\nPATH='{$real}' exec '{$real}/pgrep' \"\$@\"\n");
    }

    /**
     * How often each program started in the unchanged minute.
     *
     * @return array<string, int>
     */
    public function programsOfTheMinute(): array
    {
        $counts = array_count_values($this->linesOf($this->home.'/minute'));

        ksort($counts);

        return $counts;
    }

    /**
     * Runs the shell script with this world's PATH, a home folder of its own and the given environment.
     *
     * @param  string  $script
     * @param  array<string, string>  $environment
     * @param  string  $shell  the program that runs the script
     * @return ShellRun
     */
    public function run(string $script, array $environment = [], string $shell = 'sh'): ShellRun
    {
        $process = new Process([$shell, $script], $this->home, $this->environmentWith($environment));

        $process->setTimeout(60);

        $process->start();

        file_put_contents($this->state.'/script.pid', (string) $process->getPid());

        try {
            $process->wait();
        } catch (ProcessSignaledException) {
            return new ShellRun(self::CUT_EXIT_CODE, $process->getOutput(), $process->getErrorOutput());
        }

        return new ShellRun($process->getExitCode() ?? 1, $process->getOutput(), $process->getErrorOutput());
    }

    /**
     * The environment of a script this world runs in a terminal of its own: this world's PATH, home and docker state, the
     * mark by which what a test leaves running is ended, and the given values.
     *
     * @param  array<string, string>  $environment
     * @return array<string, string>
     */
    public function worldEnvironment(array $environment = []): array
    {
        return array_merge([
            'PATH' => $this->bin,
            'HOME' => $this->home,
            'TMPDIR' => $this->home,
            'FAKE_DOCKER_STATE' => $this->state,
            LeftPrograms::MARK => (string) getmypid(),
        ], $environment);
    }

    /**
     * Kills the running script, as a power cut would, the next time it makes this call; the call is not answered.
     */
    public function cutAt(string $call): void
    {
        $folder = $this->state.'/answers/0-cut-'.$this->recorded++;

        mkdir($folder);

        file_put_contents($folder.'/arguments', str_replace(' ', "\n", $call));
        touch($folder.'/cuts');
    }

    /**
     * Responds to the call once from the recording, before every other response.
     *
     * @param  string  $path
     * @param  string  $call
     */
    public function respondOnceFrom(string $path, string $call): void
    {
        $this->recordOnce($this->recordingIn($path), $call);
    }

    /**
     * Responds to the call once with the answer the recording holds for another call, such as a failed build of one
     * service for the build of all of them.
     *
     * @param  string  $path
     * @param  string  $recordedCall
     * @param  string  $call
     */
    public function respondOnceAs(string $path, string $recordedCall, string $call): void
    {
        $name = '0-once-'.$this->recorded++;
        $recording = $this->recordingIn($path);

        $this->writeResponse($name, $this->recordedAs($recording, $recordedCall, $call));

        touch($this->state.'/answers/'.$name.'/once');
    }

    /**
     * Responds to the call every time with the answer the recording holds for another call of the same meaning, such
     * as the version of Compose requested in full or in short.
     *
     * @param  string  $path
     * @param  string  $recordedCall
     * @param  string  $call
     */
    public function respondAs(string $path, string $recordedCall, string $call): void
    {
        $name = str_pad((string) $this->recorded++, 3, '0', STR_PAD_LEFT);
        $recording = $this->recordingIn($path);

        $this->writeResponse($name, $this->recordedAs($recording, $recordedCall, $call));
    }

    /**
     * Responds to the call from the recording while the marker file exists, before every other response, such as a
     * Docker that does not answer until it is started.
     *
     * @param  string  $path
     * @param  string  $call
     * @param  string  $marker
     */
    public function respondWhileFrom(string $path, string $call, string $marker): void
    {
        $name = '0-while-'.$this->recorded++;
        $recording = $this->recordingIn($path);

        $this->writeResponse($name, $this->recordedAs($recording, $call, $call));

        file_put_contents($this->state.'/answers/'.$name.'/while', $marker);
    }

    /**
     * Responds to the call with these arguments, unless an earlier recording holds it; unlike respondAs, an argument may
     * hold spaces.
     *
     * @param  list<string>  $arguments
     * @param  string  $output
     * @param  int  $exit
     * @param  string  $error
     */
    public function respond(array $arguments, string $output = '', int $exit = 0, string $error = ''): void
    {
        $name = str_pad((string) $this->recorded++, 3, '0', STR_PAD_LEFT);

        $this->writeResponse($name, new RecordedCall($arguments, $output, $error, $exit));
    }

    /**
     * Holds the call the next time the script makes it, until the world stops, so a test can act while it runs.
     */
    public function holdAt(string $call): void
    {
        $folder = $this->state.'/answers/0-hold-'.$this->recorded++;

        mkdir($folder);

        file_put_contents($folder.'/arguments', str_replace(' ', "\n", $call));
        touch($folder.'/holds');
    }

    /**
     * Lets every call the world holds go on.
     */
    public function release(): void
    {
        touch($this->state.'/released');
    }

    /**
     * Whether a call the world holds is being made now.
     */
    public function isHolding(): bool
    {
        return $this->files->exists($this->state.'/held');
    }

    /**
     * Every docker call the scripts made, each as its arguments joined by spaces.
     *
     * @return list<string>
     */
    public function calls(): array
    {
        return $this->linesOf($this->state.'/calls.log');
    }

    /**
     * Stops what the fake docker started and removes the world's folders.
     */
    public function stop(): void
    {
        if (! $this->files->isDirectory($this->state)) {
            return;
        }

        $this->release();

        foreach ($this->linesOf($this->state.'/servers.pid') as $pid) {
            posix_kill((int) $pid, SIGKILL);
        }

        $this->files->deleteDirectory($this->home);
    }

    /**
     * Removes the folders of worlds whose test run was killed or never stopped them.
     */
    public static function clearLeftWorlds(): void
    {
        $files = new Filesystem();

        foreach ($files->glob(sys_get_temp_dir().'/'.self::HOME_PREFIX.'*') as $home) {
            $isOld = (int) @filemtime($home) < time() - self::LEFT_AFTER_SECONDS;
            $owner = @file_get_contents($home.'/docker-state/owner.pid');
            $isLeft = $isOld || ($owner !== false && ! posix_kill((int) $owner, 0));

            // Test processes clear at the same time: only the one that moves the folder away deletes it.
            $claimed = sys_get_temp_dir().'/cleared-'.basename($home);

            if ($isLeft && @rename($home, $claimed)) {
                $files->deleteDirectory($claimed);
            }
        }
    }

    /**
     * The lines of a file the fake docker writes, without blank ones; none when it wrote no such file.
     *
     * @param  string  $file
     * @return list<string>
     */
    private function linesOf(string $file): array
    {
        if (! $this->files->exists($file)) {
            return [];
        }

        $lines = explode("\n", $this->files->get($file));

        return array_values(array_filter($lines));
    }

    /**
     * Makes the folder this world lives in.
     */
    private static function makeHome(): string
    {
        self::clearLeftWorlds();

        $home = sys_get_temp_dir().'/'.self::HOME_PREFIX.bin2hex(random_bytes(6));

        mkdir($home, 0777, true);

        return $home;
    }

    /**
     * Links each tool a script uses into the fake PATH, leaving out the ones this machine lacks.
     */
    private function linkTools(): void
    {
        $finder = new ExecutableFinder();

        foreach (self::TOOLS as $tool) {
            $path = $finder->find($tool);

            foreach (Option::fromValue($path) as $found) {
                symlink($found, $this->bin.'/'.$tool);
            }
        }

        symlink(PHP_BINARY, $this->bin.'/php');
    }

    /**
     * Puts the fake docker program on the PATH.
     */
    private function installDocker(): void
    {
        copy(__DIR__.'/Docker/fake-docker.sh', $this->bin.'/docker');

        chmod($this->bin.'/docker', 0755);
    }

    /**
     * The calls the recording holds, each with the answer its program gave.
     *
     * @param  string  $path
     * @return list<RecordedCall>
     */
    private function recordingIn(string $path): array
    {
        return array_values(
            RecordedCall::collect(json_decode($this->files->get($path), true, flags: JSON_THROW_ON_ERROR)),
        );
    }

    /**
     * Writes each recorded call as a numbered folder the fake docker reads.
     *
     * @param  list<RecordedCall>  $recording
     */
    private function record(array $recording): void
    {
        foreach ($recording as $call) {
            $name = str_pad((string) $this->recorded++, 3, '0', STR_PAD_LEFT);

            $this->writeResponse($name, $call);
        }
    }

    /**
     * Writes the recorded response to the call as one the fake docker gives once, before every other.
     *
     * @param  list<RecordedCall>  $recording
     * @param  string  $call
     */
    private function recordOnce(array $recording, string $call): void
    {
        foreach ($recording as $recorded) {
            if ($recorded->isOf($call)) {
                $name = '0-once-'.$this->recorded++;

                $this->writeResponse($name, $recorded);

                touch($this->state.'/answers/'.$name.'/once');

                return;
            }
        }

        throw RecordedCallMissing::forDocker($call);
    }

    /**
     * The recorded call of the recording, given as the answer to another call.
     *
     * @param  list<RecordedCall>  $recording
     * @param  string  $recordedCall
     * @param  string  $call
     * @return RecordedCall
     */
    private function recordedAs(array $recording, string $recordedCall, string $call): RecordedCall
    {
        foreach ($recording as $recorded) {
            if ($recorded->isOf($recordedCall)) {
                return $recorded->withArguments($call);
            }
        }

        throw RecordedCallMissing::forDocker($recordedCall);
    }

    /**
     * Writes one recorded call as the folder of the given name the fake docker reads.
     *
     * @param  string  $name
     * @param  RecordedCall  $call
     */
    private function writeResponse(string $name, RecordedCall $call): void
    {
        $folder = $this->state.'/answers/'.$name;

        mkdir($folder);

        file_put_contents($folder.'/arguments', implode("\n", $call->arguments));
        file_put_contents($folder.'/output', $call->output);
        file_put_contents($folder.'/error', $call->error);
        file_put_contents($folder.'/exit', (string) $call->exit);

        if ($call->serves) {
            touch($folder.'/serves');
        }

        if ($call->stops) {
            touch($folder.'/stops');
        }
    }

    /**
     * The environment of a run: nothing of the test process's own, only this world and the given values.
     *
     * @param  array<string, string>  $environment
     * @return array<string, string|false>
     */
    private function environmentWith(array $environment): array
    {
        $hostVariables = array_fill_keys(array_keys(getenv()), false);

        return array_merge($hostVariables, $this->worldEnvironment($environment));
    }
}
