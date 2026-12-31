<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Dto\Mount;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectEntryType;
use Domain\Projects\Enums\ProjectReadRefusal;
use Domain\Projects\Resources\ProjectStorageResource;
use Domain\Projects\Support\DockerFileReader;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What it takes to open a folder and a file of a project in Docker, counted in containers and requests.
 */
#[TestSubject(DockerFileReader::class)]
final class DockerFileReaderTest extends EngineTestCase
{
    use SeedsStorage;

    private const string FOLDER = '{"folder":{"entries":[{"name":"web","type":"folder","isPrivate":false},{"name":".env","type":"file","isPrivate":true}],"isCut":false}}';

    private const string FILE = '{"file":{"type":"text","version":"a1","text":"const a = 1;"}}';

    /**
     * What was asked over a socket.
     *
     * @var list<array<string, mixed>>
     */
    private array $questions = [];

    private int $programFetches = 0;

    private string $sharedFolder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->sharedFolder = storage_path('framework/testing/file-readers');

        config(['journal.accounts.driver_stdio_root' => $this->sharedFolder]);

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->sharedFolder));
    }

    public function test_the_first_question_starts_one_container_and_every_next_one_is_a_single_request(): void
    {
        $storage = $this->storage();
        $docker = $this->agentsDocker();
        $this->answersOnceStarted($docker);

        $folder = $this->reader()->ask($storage, ProjectQuestion::folder(''))->folder->get();

        $this->assertSame('web', $folder->entries[0]->name);
        $this->assertSame(ProjectEntryType::Folder, $folder->entries[0]->type);
        $this->assertTrue($folder->entries[1]->isPrivate);
        $this->assertCount(1, $docker->startedContainers);
        $this->assertSame(1, $this->programFetches);

        $looks = $docker->inspectionCount;
        $this->questions = [];

        $this->reader()->ask($storage, ProjectQuestion::folder('web'));
        $file = $this->reader()->ask($storage, ProjectQuestion::file('web/a.ts'))->file->get();

        $this->assertSame('const a = 1;', $file->text->get());
        $this->assertCount(1, $docker->startedContainers);
        $this->assertSame($looks, $docker->inspectionCount);
        $this->assertSame(1, $this->programFetches);
        $this->assertSame([['ask' => 'folder', 'path' => 'web'], ['ask' => 'file', 'path' => 'web/a.ts']], $this->questions);
    }

    public function test_the_container_sees_the_project_read_only_and_has_no_network(): void
    {
        $storage = $this->storage();
        $docker = $this->agentsDocker();
        $this->answersOnceStarted($docker);

        $this->reader()->ask($storage, ProjectQuestion::folder(''));

        $start = $docker->startedContainers[0];
        $writable = array_filter($start->mounts, static fn (Mount $mount): bool => ! $mount->isReadOnly);

        $this->assertTrue($start->isOffline);
        $this->assertTrue($start->isIsolated);
        $this->assertSame(['/run/files'], array_values(array_column($writable, 'target')));
        $this->assertContains('/project', array_column($start->mounts, 'target'));
    }

    public function test_a_refusal_says_why_and_an_answer_nobody_knows_counts_as_unreadable(): void
    {
        $storage = $this->storage();

        Http::fake(['http://files/*' => Http::sequence()->push('{"refused":"private"}')->push('{"other":1}')]);

        $private = $this->reader()->ask($storage, ProjectQuestion::file('.env'));
        $unknown = $this->reader()->ask($storage, ProjectQuestion::file('a'));

        $this->assertSame(ProjectReadRefusal::PrivateFile, $private->refusal->get());
        $this->assertTrue($private->file->isEmpty());
        $this->assertSame(ProjectReadRefusal::Unreadable, $unknown->refusal->get());
    }

    /**
     * Has the reader answer as soon as Docker started its container, and nobody before that.
     */
    private function answersOnceStarted(SeenDocker $docker): void
    {
        Http::fake(function (Request $request) use ($docker) {
            if (str_ends_with($request->url(), '/files-program')) {
                $this->programFetches++;

                return Http::response('program');
            }

            if ($docker->startedContainers === []) {
                throw new ConnectionException('Nobody listens.');
            }

            $this->questions[] = $request->data();

            return Http::response($request['ask'] === 'folder' ? self::FOLDER : self::FILE);
        });
    }

    private function reader(): DockerFileReader
    {
        return $this->app->make(DockerFileReader::class);
    }

    /**
     * The files of a project that are ready.
     */
    private function storage(): ProjectStorageResource
    {
        $this->actor();

        return $this->readyProject()->storages->sole()->asResource();
    }
}
