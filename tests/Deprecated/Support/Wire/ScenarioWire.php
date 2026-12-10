<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Wire;

use Closure;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Assert;
use Symfony\Component\Process\Process;
use Tests\Fixtures\Agents\TestStart;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * Forwards the replay program's real requests to the signed application routes in a test.
 */
final readonly class ScenarioWire
{
    private const string SCRIPT = 'app/Drivers/Scenario/resources/journal-scenario.sh';

    public function __construct(private TestJournal $journal, private TestStart $start) {}

    /**
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     * @param  (Closure(string, string, string): void)|null  $afterRequest
     * @param  string  $input  the lines written to the program's stdin, closed once written
     */
    public function run(
        array $arguments,
        array $environment = [],
        Closure|null $afterRequest = null,
        string $input = '',
    ): string {
        $folder = sys_get_temp_dir().'/journal-scenario-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($folder.'/bin');
        $this->prepare($folder);
        $command = ['bash', base_path(self::SCRIPT), ...$arguments];
        $variables = [
            'PATH' => $folder.'/bin:'.getenv('PATH'),
            'TMPDIR' => $folder,
            'JOURNAL_ORIGIN_FILE' => $folder.'/origin',
            'JOURNAL_SCENARIO_FIXTURES' => base_path('app/Drivers/Scenario/resources/scenario-hooks.json'),
            'SCENARIO_WIRE_EXCHANGE' => $folder,
            'JOURNAL_TOKEN' => $this->start->token,
            ...$environment,
        ];
        $process = new Process($command, $folder, $variables, $input, 25);
        $process->start();

        try {
            while ($process->isRunning()) {
                $process->checkTimeout();
                $this->forwardNextRequest($folder, $afterRequest);
                usleep(10000);
            }

            Assert::assertTrue($process->isSuccessful(), $process->getErrorOutput());

            return $process->getOutput();
        } finally {
            $process->stop();
            File::deleteDirectory($folder);
        }
    }

    private function prepare(string $folder): void
    {
        File::put($folder.'/origin', "http://journal:54700\n");
        symlink(base_path('tests/Deprecated/Fixtures/Drivers/Scenario/curl'), $folder.'/bin/curl');
        File::copy(base_path('app/Drivers/resources/journal-hook.sh'), $folder.'/bin/journal-hook');
        chmod($folder.'/bin/journal-hook', 0755);
    }

    /**
     * @param  (Closure(string, string, string): void)|null  $afterRequest
     */
    private function forwardNextRequest(string $folder, Closure|null $afterRequest = null): void
    {
        $requestFile = $folder.'/request';
        clearstatcache(true, $requestFile);

        if (! is_file($requestFile)) {
            return;
        }

        $request = json_decode(File::get($requestFile), true, flags: JSON_THROW_ON_ERROR);
        File::delete($requestFile);
        Assert::assertTrue($request['authenticated']);
        $path = $request['path'];
        $body = $request['body'];
        $response = $this->journal->agentCall($this->start, 'POST', $path, $body);
        $content = $response->getContent();
        Assert::assertIsString($content);

        if ($afterRequest !== null) {
            $afterRequest($path, $body, $content);
        }

        File::put($folder.'/response.tmp', json_encode([
            'status' => $response->getStatusCode(),
            'body' => $content,
        ], JSON_THROW_ON_ERROR));
        File::move($folder.'/response.tmp', $folder.'/response');
    }
}
