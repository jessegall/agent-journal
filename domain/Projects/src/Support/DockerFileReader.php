<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Projects\FilesProgram;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Resources\ProjectStorageResource;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\RequestException;
use Throwable;

/**
 * Asks about the files of a project in the Docker of the agents. One container for each storage stays while it is asked,
 * sees the project read only, has no network and ends by itself once nobody asks. Only jobs ask it.
 */
final readonly class DockerFileReader
{
    private const string IMAGE = 'journal-file-reader';

    private const string DOCKERFILE = 'domain/Projects/resources/file-reader/Dockerfile';

    private const string PROGRAM = '/opt/journal-files';

    private const string PROJECT_FOLDER = '/project';

    private const string SOCKET_FOLDER = '/run/files';

    private const string SOCKET = 'reader.sock';

    /**
     * The user of the container makes the socket in the folder, which is another one than that of the journal.
     */
    private const int SOCKET_FOLDER_MODE = 0777;

    private const int SECONDS_LIMIT = 10;

    /**
     * How long is waited before each next try while a container starts, in milliseconds.
     */
    private const array START_WAITS = [50, 100, 200, 400, 800, 1600];

    private const int NAME_TAKEN = 409;

    public function __construct(
        private DockerService $docker,
        private FolderSourceResolver $folderSources,
        private AccountProviderRegistry $providers,
        private FilesProgram $program,
        private Factory $http,
        private Filesystem $files,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedFolder,
    ) {}

    /**
     * The answer to the question about the files in the storage.
     */
    public function ask(ProjectStorageResource $storage, ProjectQuestion $question): ProjectAnswer
    {
        $socket = $this->socketFolderOf($storage).'/'.self::SOCKET;

        try {
            return $this->answerAt($socket, $question);
        } catch (ConnectionException) {
            $this->start($storage);

            return $this->answerAt($socket, $question, self::START_WAITS);
        }
    }

    /**
     * Hands the program that reads the storage a question, when one runs.
     */
    public function tell(ProjectStorageResource $storage, ProjectQuestion $question): void
    {
        try {
            $this->answerAt($this->socketFolderOf($storage).'/'.self::SOCKET, $question);
        } catch (ConnectionException) {
            // Nobody listens, and a program that starts lists the files anew.
        }
    }

    /**
     * What the program at the socket answers; it is tried again after each of the waits while nobody listens there.
     *
     * @param  string  $socket
     * @param  ProjectQuestion  $question
     * @param  list<int>  $waits
     * @return ProjectAnswer
     */
    private function answerAt(string $socket, ProjectQuestion $question, array $waits = []): ProjectAnswer
    {
        $reply = $this->http->baseUrl('http://files')
            ->timeout(self::SECONDS_LIMIT)
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $socket]])
            ->when($waits !== [], static fn ($request) => $request->retry($waits, when: self::isAway(...)))
            ->post('/ask', $question->body())
            ->throw();

        return ProjectAnswer::fromReply($reply->body());
    }

    /**
     * Starts the container of the storage in place of one that ended. One another worker starts at the same moment is as good.
     */
    private function start(ProjectStorageResource $storage): void
    {
        $name = $this->nameOf($storage);
        $earlier = $this->docker->inspectNamed($name);

        if ($earlier->filter(static fn (ContainerInspection $found): bool => $found->state->isRunning)->isDefined()) {
            return;
        }

        foreach ($earlier as $ended) {
            $this->docker->removeContainer($ended->id);
        }

        $socketFolder = $this->socketFolderOf($storage);

        $this->files->ensureDirectoryExists($socketFolder);

        $this->files->chmod($socketFolder, self::SOCKET_FOLDER_MODE);

        $this->docker->buildImage(new DockerImage(self::IMAGE, base_path(self::DOCKERFILE)));

        try {
            $this->docker->startContainer($this->startOf($storage, $name, $socketFolder));
        } catch (RequestException $refusal) {
            if ($refusal->response->status() !== self::NAME_TAKEN) {
                throw $refusal;
            }
        }
    }

    /**
     * What the container is started with.
     */
    private function startOf(ProjectStorageResource $storage, string $name, string $socketFolder): ContainerStart
    {
        $socket = self::SOCKET_FOLDER.'/'.self::SOCKET;

        $start = new ContainerStart(
            image: self::IMAGE,
            name: $name,
            command: [self::PROJECT_FOLDER, $socket, ...$this->providers->privateFiles()],
            mounts: [
                Mount::readOnly($this->program->path(), self::PROGRAM),
                Mount::writable($socketFolder, self::SOCKET_FOLDER),
                $this->folderSources->sourceOf($storage)->readOnlyAt(self::PROJECT_FOLDER),
            ],
        );

        return $start->isolatedWithin(ContainerLimit::of(cores: 1, memory: 1))->asTemporary();
    }

    /**
     * The folder the container and the journal share for its socket. Files that took the place of others have another one.
     */
    private function socketFolderOf(ProjectStorageResource $storage): string
    {
        return "{$this->sharedFolder}/readers/{$this->nameOf($storage)}";
    }

    /**
     * The name of the container, short enough for the path of a socket.
     */
    private function nameOf(ProjectStorageResource $storage): string
    {
        return 'files-'.substr(hash('sha256', "{$storage->id}:{$storage->generation}"), 0, 32);
    }

    /**
     * Whether nobody listens yet.
     */
    private static function isAway(Throwable $failure): bool
    {
        return $failure instanceof ConnectionException;
    }
}
