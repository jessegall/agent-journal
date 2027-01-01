<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Jobs\ReadFolderAccess;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadFolderAccess::class)]
final class ReadFolderAccessTest extends EngineTestCase
{
    private const string REFUSAL = 'it is a link to another place';

    use CountsDatabaseQueries;
    use SeedsStorage;

    public function test_a_given_folder_is_ready_and_a_refused_one_says_why(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $given = $this->waitingFolder($this->projectIn(''), '/srv/work/atlas');
        $refused = $this->waitingFolder($this->projectIn(''), '/srv/work/zeus');

        file_put_contents("{$exports}/bound.list", "{$given->id} 16777220:1234 /srv/work/atlas\n");
        file_put_contents("{$exports}/refusal.txt", "{$refused->id} ".self::REFUSAL."\n");

        Bus::fake([InspectFolder::class]);

        $this->read();

        $this->assertSame(ProjectStorageStatus::NotChecked, $given->fresh()->status);

        Bus::assertDispatched(
            InspectFolder::class,
            static fn (InspectFolder $job): bool => $job->storageId === $given->id,
        );

        $this->assertSame(ProjectStorageStatus::Refused, $refused->fresh()->status);
        $this->assertSame(self::REFUSAL, $refused->fresh()->note->get());
    }

    public function test_a_folder_the_server_waits_with_says_so_and_keeps_waiting(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $storage = $this->waitingFolder($this->projectIn(''), '/srv/work/atlas');

        file_put_contents("{$exports}/status", "waiting\n");

        $this->read();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->fresh()->status);
        $this->assertSame(__('projects.access.waiting_for_agents'), $storage->fresh()->note->get());
    }

    public function test_the_script_s_files_are_read_once_however_many_folders_wait(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $given = $this->waitingFolder($this->projectIn(''), '/srv/work/atlas');
        $refused = $this->waitingFolder($this->projectIn(''), '/srv/work/zeus');
        $waiting = $this->waitingFolder($this->projectIn(''), '/srv/work/hera');

        file_put_contents("{$exports}/bound.list", "{$given->id} 16777220:1234 /srv/work/atlas\n");
        file_put_contents("{$exports}/refusal.txt", "{$refused->id} ".self::REFUSAL."\n");

        Bus::fake([InspectFolder::class]);

        $files = new class extends Filesystem
        {
            /**
             * @var list<string>
             */
            public array $readPaths = [];

            #[Override]
            public function get($path, $lock = false)
            {
                $this->readPaths[] = $path;

                return parent::get($path, $lock);
            }
        };

        $this->instance(Filesystem::class, $files);

        $this->read();

        $this->assertSame([1], array_values(array_unique(array_count_values($files->readPaths))));
        $this->assertSame(ProjectStorageStatus::Refused, $refused->fresh()->status);
        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $waiting->fresh()->status);
        Bus::assertDispatchedTimes(InspectFolder::class, 1);
    }

    public function test_a_given_folder_the_owner_has_to_say_yes_to_again_waits_for_access(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $storage = $this->waitingFolder($this->projectIn(''), '/srv/work/atlas');

        file_put_contents("{$exports}/bound.list", "{$storage->id} 16777220:1234 /srv/work/atlas\n");

        Bus::fake([InspectFolder::class]);

        $this->read();

        file_put_contents("{$exports}/bound.list", '');
        file_put_contents("{$exports}/unconfirmed", "{$storage->id}\n");

        $this->read();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->fresh()->status);
        $this->assertSame(__('projects.access.confirm_again'), $storage->fresh()->note->get());
    }

    #[WritesRecords('more projects and folders than a test has time to create one by one')]
    public function test_reconfirmation_reaches_the_named_folder_with_more_than_five_hundred_waiting_projects(): void
    {
        $this->actor();
        $exports = $this->exportsFolder();
        $project = $this->projectIn('');
        $storage = $this->waitingFolder($project, '/srv/work/atlas');
        $number = (int) Project::query()->max('number');
        $projects = [];
        $storages = [];

        foreach (range(1, 501) as $offset) {
            $projectId = strtolower((string) Str::ulid());
            $projects[] = [
                ...$project->getRawOriginal(),
                'id' => $projectId,
                'number' => $number + $offset,
                'short_name' => sprintf('X%04d', $offset),
            ];
            $storages[] = [
                ...$storage->getRawOriginal(),
                'id' => strtolower((string) Str::ulid()),
                'generation' => strtolower((string) Str::ulid()),
                'project_id' => $projectId,
            ];
        }

        DB::table('projects')->insert($projects);
        DB::table('project_storage')->insert($storages);
        $lastId = $storages[array_key_last($storages)]['id'];
        $this->recordReady($storage);
        file_put_contents("{$exports}/unconfirmed", "{$storage->id}\n");
        file_put_contents("{$exports}/refusal.txt", "{$lastId} ".self::REFUSAL."\n");
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));
        $queries = $this->queriesOn('project_storage', $this->read(...));

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->fresh()->status);
        $status = DB::table('project_storage')->where('id', $lastId)->value('status');

        $this->assertSame(ProjectStorageStatus::Refused->value, $status);
        $this->assertLessThanOrEqual(20, count($queries));
    }

    /**
     * @return void
     */
    private function read(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new ReadFolderAccess());
    }
}
