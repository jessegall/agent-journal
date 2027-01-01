<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script in the agent image that has the Docker of a project started by the first program that connects to it.
 */
#[TestSubject('app/Drivers/resources/journal-docker-door.sh')]
final class DockerDoorScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'app/Drivers/resources/journal-docker-door.sh';

    /**
     * Stands in for socat. The Docker answers once its file is there; a listener stays until it is ended.
     */
    private const string SOCAT = <<<'SH'
        #!/bin/sh
        echo "$*" >> "$TEST_FOLDER/calls"
        case "$*" in
            -u*) [ -f "$TEST_FOLDER/docker.sock" ] ;;
            *UNIX-LISTEN*) exec sleep 60 ;;
            *) echo 'answer of the Docker' ;;
        esac
        SH;

    /**
     * Stands in for curl: the journal starts the Docker, unless the test has it refuse.
     */
    private const string CURL = <<<'SH'
        #!/bin/sh
        cat > /dev/null
        echo "$*" >> "$TEST_FOLDER/requests"
        [ -f "$TEST_FOLDER/refuses" ] || : > "$TEST_FOLDER/docker.sock"
        printf '{"message":"It did not start."}'
        SH;

    private string $folder = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/door-'.Str::lower(Str::random(8));

        File::ensureDirectoryExists("{$this->folder}/bin");
        File::ensureDirectoryExists("{$this->folder}/bundle/lib");
        $library = 'lib/signed-request.sh';

        File::copy(base_path("resources/terminal/{$library}"), "{$this->folder}/bundle/{$library}");
        File::put("{$this->folder}/origin", "http://journal:54700\n");

        foreach (['socat' => self::SOCAT, 'curl' => self::CURL] as $name => $script) {
            File::put("{$this->folder}/bin/{$name}", $script);
            File::chmod("{$this->folder}/bin/{$name}", 0755);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        foreach (File::glob("{$this->folder}/door.sock.pid") as $file) {
            posix_kill((int) File::get($file), SIGKILL);
        }

        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_first_connection_has_the_journal_start_the_docker_and_the_next_reach_it_directly(): void
    {
        $this->runDoor('open')->throw();

        $listener = (int) File::get("{$this->folder}/door.sock.pid");

        $this->assertTrue(posix_kill($listener, 0));
        $this->assertFileDoesNotExist("{$this->folder}/requests");

        $answer = $this->runDoor('connect')->throw()->output();

        $this->assertSame("answer of the Docker\n", $answer);
        $this->assertStringContainsString(
            'http://journal:54700/projects/docker',
            File::get("{$this->folder}/requests"),
        );
        $this->assertSame("{$this->folder}/docker.sock", readlink("{$this->folder}/door.sock"));
        $this->assertFileDoesNotExist("{$this->folder}/door.sock.pid");

        $this->runDoor('connect')->throw();

        $this->assertCount(1, File::lines("{$this->folder}/requests")->filter());
    }

    public function test_a_docker_that_runs_already_is_led_to_without_a_door(): void
    {
        File::put("{$this->folder}/docker.sock", '');

        $this->runDoor('open')->throw();

        $this->assertSame("{$this->folder}/docker.sock", readlink("{$this->folder}/door.sock"));
        $this->assertFileDoesNotExist("{$this->folder}/door.sock.pid");
        $this->assertStringNotContainsString('UNIX-LISTEN', File::get("{$this->folder}/calls"));
    }

    public function test_a_docker_that_does_not_come_is_refused_in_the_words_of_the_journal(): void
    {
        File::put("{$this->folder}/refuses", '');

        $answer = $this->runDoor('connect', "HEAD /_ping HTTP/1.1\r\nHost: docker\r\n\r\n")->output();

        $this->assertStringStartsWith("HTTP/1.1 503 Service Unavailable\r\n", $answer);
        $this->assertStringContainsString('Content-Length: 31', $answer);
        $this->assertStringEndsWith("\r\n\r\n".'{"message":"It did not start."}', $answer);
    }

    public function test_the_connections_after_a_refusal_are_answered_at_once_without_asking_the_journal(): void
    {
        File::put("{$this->folder}/refuses", '');

        $first = $this->runDoor('connect', "HEAD /_ping HTTP/1.1\r\n\r\n")->output();
        $asked = File::lines("{$this->folder}/requests")->filter()->count();
        $next = $this->runDoor('connect', "HEAD /_ping HTTP/1.1\r\n\r\n")->output();

        $this->assertSame(2, $asked);
        $this->assertSame($first, $next);
        $this->assertCount($asked, File::lines("{$this->folder}/requests")->filter());
    }

    public function test_a_denied_door_answers_without_asking_the_journal(): void
    {
        $reason = 'Docker is off for this project.';
        $first = $this->runDoor('connect', "HEAD /_ping HTTP/1.1\r\n\r\n", 'off')->output();
        $next = $this->runDoor('connect', "HEAD /_ping HTTP/1.1\r\n\r\n", 'off')->output();

        $this->assertStringContainsString($reason, $first);
        $this->assertSame($first, $next);
        $this->assertFileDoesNotExist("{$this->folder}/requests");

        $profile = $this->runDoor('connect', "HEAD /_ping HTTP/1.1\r\n\r\n", 'profile')->output();

        $this->assertStringContainsString("Your profile doesn't allow Docker.", $profile);
    }

    /**
     * Runs the script with what a client sends, and gives how it ended.
     */
    private function runDoor(string $mode, string $request = '', string $reason = ''): ProcessResult
    {
        return Process::env([
            'PATH' => "{$this->folder}/bin:".getenv('PATH'),
            'TEST_FOLDER' => $this->folder,
            'JOURNAL_BUNDLE' => "{$this->folder}/bundle",
            'JOURNAL_ORIGIN_FILE' => "{$this->folder}/origin",
            'JOURNAL_DOCKER_DOOR' => "{$this->folder}/door.sock",
            'PROJECT_DOCKER' => "{$this->folder}/docker.sock",
            'JOURNAL_DOCKER_START_SECONDS' => '0',
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_DOCKER_REFUSAL' => $reason,
        ])->input($request)->run(['sh', base_path(self::SCRIPT), $mode]);
    }
}
