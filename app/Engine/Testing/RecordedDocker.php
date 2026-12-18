<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Options\Option;
use App\Engine\Records\Attributes\DecodesAnyJson;
use App\Engine\Testing\Exceptions\RecordedCallMissing;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Exception\ProcessSignaledException;
use Symfony\Component\Process\Process;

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
        'id',
        'jq',
        'kill',
        'ls',
        'mkdir',
        'mktemp',
        'mv',
        'od',
        'rm',
        'rmdir',
        'script',
        'sed',
        'sh',
        'sleep',
        'sort',
        'stat',
        'stty',
        'tail',
        'tar',
        'tr',
        'uname',
        'wc',
    ];

    /**
     * The exit code of a script a cut killed, as a shell reports a process ended by SIGKILL.
     */
    private const int CUT_EXIT_CODE = 137;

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

        $this->linkTools();

        file_put_contents($this->state.'/router.php', "<?php\nhttp_response_code(\$_SERVER['REQUEST_URI'] === '/up' ? 200 : 404);\n");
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
    #[DecodesAnyJson]
    public static function fromFiles(array $paths): self
    {
        $docker = new self(self::makeHome());

        $docker->installDocker();

        foreach ($paths as $path) {
            $docker->record(json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR));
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
    public function addProgram(string $name, string $script): void
    {
        $this->files->put($this->bin.'/'.$name, $script);

        $this->files->chmod($this->bin.'/'.$name, 0755);
    }

    /**
     * Puts a program on this world's PATH that answers from the recording as docker does, each recorded call's first
     * argument being the program's name, such as kubectl or helm.
     */
    #[DecodesAnyJson]
    public function addRecordedProgram(string $name, string $path): void
    {
        $this->files->copy(__DIR__.'/Docker/fake-docker.sh', $this->bin.'/'.$name);

        $this->files->chmod($this->bin.'/'.$name, 0755);

        $this->record(json_decode($this->files->get($path), true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * Takes a tool off this world's PATH, as on a machine that lacks it.
     */
    public function removeTool(string $tool): void
    {
        $this->files->delete($this->bin.'/'.$tool);
    }

    /**
     * Runs the shell script with this world's PATH, a home folder of its own and the given environment.
     *
     * @param  string  $script
     * @param  array<string, string>  $environment
     * @return ShellRun
     */
    public function run(string $script, array $environment = []): ShellRun
    {
        $process = new Process(['sh', $script], $this->home, $this->environmentWith($environment));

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
     * The environment of a script this world runs in a terminal of its own: this world's PATH, home and docker state,
     * and the given values.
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
    #[DecodesAnyJson]
    public function respondOnceFrom(string $path, string $call): void
    {
        $this->recordOnce(json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR), $call);
    }

    /**
     * Responds to the call once with the answer the recording holds for another call, such as a failed build of one
     * service for the build of all of them.
     *
     * @param  string  $path
     * @param  string  $recordedCall
     * @param  string  $call
     */
    #[DecodesAnyJson]
    public function respondOnceAs(string $path, string $recordedCall, string $call): void
    {
        $name = '0-once-'.$this->recorded++;
        $recording = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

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
    #[DecodesAnyJson]
    public function respondAs(string $path, string $recordedCall, string $call): void
    {
        $name = str_pad((string) $this->recorded++, 3, '0', STR_PAD_LEFT);
        $recording = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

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
    #[DecodesAnyJson]
    public function respondWhileFrom(string $path, string $call, string $marker): void
    {
        $name = '0-while-'.$this->recorded++;
        $recording = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        $this->writeResponse($name, $this->recordedAs($recording, $call, $call));

        file_put_contents($this->state.'/answers/'.$name.'/while', $marker);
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
        touch($this->state.'/released');

        foreach ($this->linesOf($this->state.'/servers.pid') as $pid) {
            posix_kill((int) $pid, SIGTERM);
        }

        $this->files->deleteDirectory($this->home);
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
        $home = sys_get_temp_dir().'/journal-recorded-docker-'.bin2hex(random_bytes(6));

        mkdir($home, 0777, true);

        return $home;
    }

    /**
     * Links each tool a script uses into the fake PATH, leaving out the ones this machine lacks.
     */
    private function linkTools(): void
    {
        foreach (self::TOOLS as $tool) {
            $path = $this->pathOf($tool);

            if (Option::fromText($path)->isDefined()) {
                symlink($path, $this->bin.'/'.$tool);
            }
        }

        symlink(PHP_BINARY, $this->bin.'/php');
    }

    /**
     * Where this machine keeps the program, or nothing when it has none.
     */
    private function pathOf(string $tool): string
    {
        $search = new Process(['sh', '-c', 'command -v '.$tool]);

        $search->run();

        return trim($search->getOutput());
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
     * Writes each recorded call as a numbered folder the fake docker reads.
     *
     * @param  list<array{arguments: list<string>, output: string, error: string, exit: int, serves?: bool, stops?: bool}>  $recording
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
     * @param  list<array{arguments: list<string>, output: string, error: string, exit: int, serves?: bool, stops?: bool}>  $recording
     * @param  string  $call
     */
    private function recordOnce(array $recording, string $call): void
    {
        foreach ($recording as $recorded) {
            $isCall = implode(' ', $recorded['arguments']) === $call;

            if ($isCall) {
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
     * @param  list<array{arguments: list<string>, output: string, error: string, exit: int, serves?: bool, stops?: bool}>  $recording
     * @param  string  $recordedCall
     * @param  string  $call
     * @return array{arguments: list<string>, output: string, error: string, exit: int, serves?: bool, stops?: bool}
     */
    private function recordedAs(array $recording, string $recordedCall, string $call): array
    {
        foreach ($recording as $recorded) {
            if (implode(' ', $recorded['arguments']) === $recordedCall) {
                return ['arguments' => explode(' ', $call)] + $recorded;
            }
        }

        throw RecordedCallMissing::forDocker($recordedCall);
    }

    /**
     * Writes one recorded call as the folder of the given name the fake docker reads.
     *
     * @param  string  $name
     * @param  array{arguments: list<string>, output: string, error: string, exit: int, serves?: bool, stops?: bool}  $call
     */
    private function writeResponse(string $name, array $call): void
    {
        $folder = $this->state.'/answers/'.$name;

        mkdir($folder);

        file_put_contents($folder.'/arguments', implode("\n", $call['arguments']));
        file_put_contents($folder.'/output', $call['output']);
        file_put_contents($folder.'/error', $call['error']);
        file_put_contents($folder.'/exit', (string) $call['exit']);

        if (($call['serves'] ?? null) === true) {
            touch($folder.'/serves');
        }

        if (($call['stops'] ?? null) === true) {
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
