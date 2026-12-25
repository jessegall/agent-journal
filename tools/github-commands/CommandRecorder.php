<?php

declare(strict_types=1);

namespace Tools\GithubCommands;

use RuntimeException;

/**
 * Runs the GitHub command line with its requests going to a local socket, and keeps each of them.
 */
final class CommandRecorder
{
    private const int SECONDS_LIMIT = 15;

    /**
     * What the journal gives no agent: the e-mail addresses of its user.
     */
    private const array LEFT_OUT = ['viewerDefaultCommitEmail', 'viewerPossibleCommitEmails'];

    /**
     * @var resource
     */
    private $server;

    /**
     * @param  GithubSchema  $schema
     * @param  string  $folder  where the command line stands, and where it may write
     */
    public function __construct(private readonly GithubSchema $schema, private readonly string $folder)
    {
        $socket = "{$folder}/socket";

        $this->server = stream_socket_server("unix://{$socket}") ?: throw new RuntimeException('No socket.');

        file_put_contents("{$folder}/config.yml", "version: \"1\"\nprompt: disabled\nhttp_unix_socket: {$socket}\n");
        file_put_contents("{$folder}/a.txt", 'a');

        mkdir("{$folder}/work");
    }

    /**
     * What the command requests, with ALL in it replaced by every value it knows. A command that fails says so on the screen.
     *
     * @param  string  $command
     * @return array{command: string, requests: list<array<string, mixed>>}
     */
    public function record(string $command): array
    {
        if (str_ends_with($command, ' ALL')) {
            [, , $help] = $this->run(substr($command, 0, -4));

            preg_match_all('/^  (\w+)$/m', $help, $names);

            $command = substr($command, 0, -3).implode(',', array_diff($names[1], self::LEFT_OUT));
        }

        [$requests, $exitCode, $problem] = $this->run($command);

        $words = implode(' ', array_slice(explode(' ', $command), 0, 8));

        fwrite(STDOUT, count($requests)." requests, exit {$exitCode}: {$words}\n");

        if ($exitCode !== 0) {
            fwrite(STDOUT, "    {$problem}\n");
        }

        return [
            'command' => $command,
            'requests' => $requests,
        ];
    }

    /**
     * Runs the command and responds to its requests until it is over.
     *
     * @param  string  $command
     * @return array{list<array<string, mixed>>, int, string}
     */
    private function run(string $command): array
    {
        // What it learned of GitHub's API in an earlier command is forgotten, so each command stands alone.
        exec('rm -rf '.escapeshellarg("{$this->folder}/.cache"));

        $github = new MadeUpGithub($this->schema, $this->folder, "{$command} ");
        $output = "{$this->folder}/output";

        $process = proc_open(
            "exec {$this->folder}/bin/gh {$command}",
            [['file', '/dev/null', 'r'], ['file', $output, 'w'], ['file', "{$output}.problem", 'w']],
            $pipes,
            "{$this->folder}/work",
            [
                'GH_CONFIG_DIR' => $this->folder,
                'GH_TOKEN' => 'none',
                'GH_NO_UPDATE_NOTIFIER' => '1',
                'GH_TELEMETRY' => 'false',
                'HOME' => $this->folder,
                'PATH' => (string) getenv('PATH'),
            ],
        ) ?: throw new RuntimeException('The command line did not start.');

        $requests = [];
        $deadline = microtime(true) + self::SECONDS_LIMIT;

        while (microtime(true) < $deadline) {
            $connection = @stream_socket_accept($this->server, 0.05);

            if ($connection !== false) {
                $requests = [...$requests, ...$this->respond($connection, $github)];

                continue;
            }

            $status = proc_get_status($process);

            if (! $status['running']) {
                return [$requests, $status['exitcode'], trim((string) file_get_contents("{$output}.problem"))];
            }
        }

        proc_terminate($process);

        return [$requests, -1, 'It took too long.'];
    }

    /**
     * Reads one request, responds to it, and gives it back.
     *
     * @param  resource  $connection
     * @param  MadeUpGithub  $github
     * @return list<array<string, mixed>>
     */
    private function respond($connection, MadeUpGithub $github): array
    {
        $lines = [];

        while (($line = fgets($connection)) !== false && filled(trim($line))) {
            $lines[] = $line;
        }

        if ($lines === []) {
            return [];
        }

        $head = implode($lines);

        preg_match('#^(\w+) /(\S*)#', $head, $first);
        preg_match('/^host: *(\S+)/im', $head, $host);

        $text = self::bodyAfter($head, $connection);
        $body = json_decode($text);
        $path = explode('?', $first[2])[0];

        [$status, $response] = $path === 'graphql'
            ? $github->graphql(json_decode($text, associative: true))
            : $github->rest($first[1], $path, str_contains($head, 'v3.diff'));

        $type = str_starts_with((string) $response, 'PK') ? 'application/zip' : 'application/json';

        fwrite($connection, "HTTP/1.1 {$status} Made up\r\nContent-Type: {$type}\r\nX-Oauth-Scopes: repo, workflow\r\n"
            .'Content-Length: '.strlen((string) $response)."\r\nConnection: close\r\n\r\n{$response}");

        fclose($connection);

        return [[
            'host' => $host[1],
            'method' => $first[1],
            'path' => $first[2],
            ...(blank($text) ? [] : ['body' => $body ?? 'file']),
        ]];
    }

    /**
     * The body of the request, by its length or in the pieces it comes in.
     *
     * @param  string  $head
     * @param  resource  $connection
     * @return string
     */
    private static function bodyAfter(string $head, $connection): string
    {
        if (preg_match('/^content-length: *(\d+)/im', $head, $length) === 1) {
            return (string) stream_get_contents($connection, (int) $length[1]);
        }

        $pieces = [];

        if (preg_match('/^transfer-encoding: *chunked/im', $head) === 1) {
            while (($size = (int) hexdec(trim((string) fgets($connection)))) > 0) {
                $pieces[] = stream_get_contents($connection, $size);

                fgets($connection);
            }
        }

        return implode($pieces);
    }
}
