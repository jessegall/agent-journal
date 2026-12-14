<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Records\Attributes\DecodesAnyJson;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * A fake docker program on the PATH of a shell script, answering from a real, sanitized recording: each recorded call
 * has its arguments, output, error output and exit code. It keeps every call it was asked, and a call the recording
 * does not hold fails with exit code 99.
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
        'date',
        'dirname',
        'env',
        'find',
        'grep',
        'gzip',
        'head',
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
        'tail',
        'tar',
        'tr',
        'uname',
        'wc',
    ];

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

        $process->run();

        return new ShellRun($process->getExitCode() ?? 1, $process->getOutput(), $process->getErrorOutput());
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
            $found = new Process(['sh', '-c', 'command -v '.$tool])->mustRun()->getOutput();
            $path = trim($found);

            if ($path !== '') {
                symlink($path, $this->bin.'/'.$tool);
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
     * Writes each recorded call as a numbered folder the fake docker reads.
     *
     * @param  list<array{arguments: list<string>, output: string, error: string, exit: int, serves?: bool, stops?: bool}>  $recording
     */
    private function record(array $recording): void
    {
        foreach ($recording as $call) {
            $folder = $this->state.'/answers/'.str_pad((string) $this->recorded++, 3, '0', STR_PAD_LEFT);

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

        return array_merge($hostVariables, [
            'PATH' => $this->bin,
            'HOME' => $this->home,
            'TMPDIR' => $this->home,
            'FAKE_DOCKER_STATE' => $this->state,
        ], $environment);
    }
}
