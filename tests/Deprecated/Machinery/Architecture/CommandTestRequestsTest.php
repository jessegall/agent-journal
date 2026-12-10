<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CommandTestRequestScan;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\TestCase;

/**
 * A command test runs its command; a request to a route, an MCP tool or a host belongs to the route or tool test.
 * The command tests of the host routes still send host calls, and each leaves the waiting list once it stops.
 */
final class CommandTestRequestsTest extends TestCase
{
    /**
     * The path of a command test, in core or in a domain.
     */
    private const string COMMAND_TEST = '#^(tests|domain/[^/]+/tests)/Commands/.+Test\.php$#';

    /**
     * The command tests that still send host calls, each left off the list once its host route is gone.
     */
    private const array WAITING = [
    ];

    public function test_no_command_test_sends_a_request_but_those_waiting_on_their_routes_removal(): void
    {
        $sending = $this->requestsByFile($this->commandTestFiles());

        $actual = array_diff_key($sending, array_flip(self::WAITING));
        $this->assertSame(
            [],
            $actual,
            'These command tests send a request, by line; run the command with the test journal, and prove the request in its route or tool test:',
        );
        $this->assertSame(
            [],
            array_values(array_diff(self::WAITING, array_keys($sending))),
            'These command tests no longer send a request; take them off the waiting list:',
        );
    }

    public function test_a_command_test_that_posts_or_calls_a_tool_is_named_with_its_lines(): void
    {
        $fixture = 'tests/Deprecated/Fixtures/CommandTests/PostingCommandScenario.php';

        $actual = $this->requestsByFile([$fixture]);
        $this->assertSame([$fixture => [
            21,
            23,
            27,
        ]], $actual);
    }

    /**
     * @return list<string>
     */
    private function commandTestFiles(): array
    {
        $files = [];

        foreach ([
            base_path('tests/Commands'),
            base_path('domain'),
        ] as $folder) {
            foreach (DomainFileReader::filesUnder($folder) as $file) {
                $path = substr($file->getPathname(), strlen(base_path()) + 1);

                if (preg_match(self::COMMAND_TEST, $path) === 1) {
                    $files[] = $path;
                }
            }
        }

        sort($files);

        return $files;
    }

    /**
     * Each file that sends a request, with the lines its requests start on.
     *
     * @param  list<string>  $files
     * @return array<string, list<int>>
     */
    private function requestsByFile(array $files): array
    {
        $absolute = array_map(base_path(...), $files);
        $linesByFile = ArchitectureTester::findingsByFile(CommandTestRequestScan::class, $absolute);
        $relative = array_map(fn (string $file) => substr($file, strlen(base_path()) + 1), array_keys($linesByFile));

        return array_filter(array_combine($relative, array_values($linesByFile)));
    }
}
