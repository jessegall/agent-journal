<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\DockerCheckoutFileReader;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockerCheckoutFileReader::class)]
final class DockerCheckoutFileReaderTest extends EngineTestCase
{
    use EndsStorageWork;
    use SeedsStorage;

    private const string INSTRUCTIONS = "#Agents\nWork-in-small-steps.\n";

    public function test_a_file_of_the_agents_folder_is_read_as_it_is_with_the_folder_seen_read_only(): void
    {
        $actor = $this->actor();

        $this->readyCheckout();

        $docker = $this->agentsDocker();

        $docker->output = "file\n".self::INSTRUCTIONS;

        $text = $this->app->make(CheckoutFileReader::class)->read($actor, 'AGENTS.md');
        $reader = $docker->startedContainers[0];

        $this->assertSame(self::INSTRUCTIONS, $text->get());
        $this->assertSame('/projects/atlas', $reader->mounts[0]->source->get());
        $this->assertSame('/checkout', $reader->mounts[0]->target);
        $this->assertTrue($reader->mounts[0]->isReadOnly);
        $this->assertSame('AGENTS.md', $reader->environment->valueOf('FILE')->get());
    }

    public function test_a_missing_file_is_none_and_a_link_out_of_the_folder_is_refused(): void
    {
        $actor = $this->actor();

        $this->readyCheckout();

        $docker = $this->agentsDocker();
        $store = $this->app->make(CheckoutFileReader::class);

        $docker->output = "missing\n";

        $this->assertTrue($store->read($actor, 'CLAUDE.md')->isEmpty());

        $docker->output = "outside\n";

        $this->expectExceptionObject(CheckoutFileRefused::outside('CLAUDE.md'));

        $store->read($actor, 'CLAUDE.md');
    }

    public function test_the_skills_in_the_named_folders_are_listed_and_too_many_are_refused(): void
    {
        $actor = $this->actor();

        $this->readyCheckout();

        $docker = $this->agentsDocker();
        $store = $this->app->make(CheckoutFileReader::class);

        $docker->output = "file\n.claude/skills/deploy/SKILL.md\n.agents/skills/review/SKILL.md\n";

        $folders = ['.claude/skills', '.agents/skills'];

        $paths = $store->list($actor, $folders, 'SKILL.md');

        $this->assertSame(['.claude/skills/deploy/SKILL.md', '.agents/skills/review/SKILL.md'], $paths);

        $expected = implode(' ', $folders);
        $actual = $docker->startedContainers[0]->environment->valueOf('FOLDERS')->get();

        $this->assertSame(
            $expected,
            $actual,
        );

        $docker->output = "too_many\n";

        $this->expectExceptionObject(CheckoutFileRefused::tooMany('SKILL.md', DockerCheckoutFileReader::FILES_LIMIT));

        $store->list($actor, ['.claude/skills'], 'SKILL.md');
    }

    public function test_agents_that_start_on_one_commit_share_one_read_and_one_that_ran_reads_its_own_folder(): void
    {
        $first = $this->actor();
        $second = $this->newActor();
        $docker = $this->agentsDocker();

        $this->giveFolderOf('repository@commit');

        $docker->output = "file\n".self::INSTRUCTIONS;

        $store = $this->app->make(CheckoutFileReader::class);

        $this->assertSame(self::INSTRUCTIONS, $store->read($first, 'AGENTS.md')->get());
        $this->assertSame(self::INSTRUCTIONS, $store->read($second, 'AGENTS.md')->get());
        $this->assertCount(1, $docker->startedContainers);

        $store->read($first, 'CLAUDE.md');

        $this->assertCount(2, $docker->startedContainers);

        $token = DriverRun::hashOf('ran');

        $this->dispatch(new CreateDriverRunCommand($first->actorId(), 'inbox:one', $token, StreamJsonDriver::class));

        $store->read($first, 'AGENTS.md');

        $this->assertCount(3, $docker->startedContainers);
    }

    public function test_an_actor_without_a_folder_on_the_server_reads_nothing(): void
    {
        $actor = $this->actor();
        $docker = $this->agentsDocker();

        $this->assertTrue($this->app->make(CheckoutFileReader::class)->read($actor, 'AGENTS.md')->isEmpty());
        $this->assertSame([], $docker->startedContainers);
    }

    public function test_the_reader_script_reads_a_file_and_refuses_a_link_out_a_large_file_and_too_many_files(): void
    {
        $folder = sys_get_temp_dir().'/checkout-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/.claude/skills/deploy");
        File::ensureDirectoryExists("{$folder}/.claude/skills/review");

        File::put("{$folder}/AGENTS.md", self::INSTRUCTIONS);
        File::put("{$folder}/.claude/skills/deploy/SKILL.md", 'a');
        File::put("{$folder}/.claude/skills/review/SKILL.md", 'b');

        symlink('/etc/hostname', "{$folder}/CLAUDE.md");

        $expected = implode("\n", ['file', self::INSTRUCTIONS]);

        $actual = $this->readerPrints($folder, [
            'MODE' => 'read',
            'FILE' => 'AGENTS.md',
        ]);

        $this->assertSame($expected, $actual);

        $readerPrints = $this->readerPrints($folder, [
            'MODE' => 'read',
            'FILE' => 'GEMINI.md',
        ]);

        $this->assertSame("missing\n", $readerPrints);

        $this->assertSame("outside\n", $this->readerPrints($folder, [
            'MODE' => 'read',
            'FILE' => 'CLAUDE.md',
        ]));

        $this->assertSame("too_large\n", $this->readerPrints($folder, [
            'MODE' => 'read',
            'FILE' => 'AGENTS.md',
            'BYTES_LIMIT' => '4',
        ]));

        $this->assertSame("too_many\n", $this->readerPrints($folder, [
            'MODE' => 'list',
            'FOLDERS' => '.claude/skills',
            'NAME' => 'SKILL.md',
            'FILES_LIMIT' => '1',
        ]));

        $listed = $this->readerPrints($folder, [
            'MODE' => 'list',
            'FOLDERS' => '.claude/skills ../outside',
            'NAME' => 'SKILL.md',
        ]);

        $this->assertSame([
            'file',
            '.claude/skills/deploy/SKILL.md',
            '.claude/skills/review/SKILL.md',
        ], $this->sortedLinesOf($listed));
    }

    public function test_an_import_of_a_private_file_is_refused_also_through_a_link_or_when_git_ignores_it(): void
    {
        $folder = sys_get_temp_dir().'/checkout-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/CLAUDE.local.md", 'mine');
        File::put("{$folder}/notes.md", 'n');
        File::put("{$folder}/.gitignore", "notes.md\n");

        symlink("{$folder}/CLAUDE.local.md", "{$folder}/guide.md");

        Process::path($folder)->run(['git', 'init', '-q'])->throw();

        $privateLink = $this->readerPrints($folder, [
            'MODE' => 'read',
            'FILE' => 'guide.md',
            'IMPORTED' => 'yes',
            'PRIVATE_FILES' => 'CLAUDE.local.md',
        ]);

        $ignored = $this->readerPrints($folder, [
            'MODE' => 'read',
            'FILE' => 'notes.md',
            'IMPORTED' => 'yes',
        ]);

        $notImported = $this->readerPrints($folder, [
            'MODE' => 'read',
            'FILE' => 'notes.md',
        ]);

        File::deleteDirectory($folder);

        $this->assertSame("private\n", $privateLink);
        $this->assertSame("private\n", $ignored);
        $this->assertSame(implode("\n", ['file', 'n']), $notImported);
    }

    public function test_a_file_named_like_another_drivers_private_file_is_read_when_the_driver_names_none(): void
    {
        $folder = sys_get_temp_dir().'/checkout-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/CLAUDE.local.md", 'mine');

        Process::path($folder)->run(['git', 'init', '-q'])->throw();

        $printed = $this->readerPrints($folder, [
            'MODE' => 'read',
            'FILE' => 'CLAUDE.local.md',
            'IMPORTED' => 'yes',
            'PRIVATE_FILES' => '',
        ]);

        File::deleteDirectory($folder);

        $this->assertSame(implode("\n", ['file', 'mine']), $printed);
    }

    /**
     * What the reader script printed for the folder with the values given.
     *
     * @param  string  $folder
     * @param  array<string, string>  $values
     * @return string
     */
    private function readerPrints(string $folder, array $values): string
    {
        $script = base_path('app/Drivers/resources/checkout-files/checkout-files.sh');

        $environment = [
            'CHECKOUT' => $folder,
            'BYTES_LIMIT' => '1000',
            'FILES_LIMIT' => '10',
            ...$values,
        ];

        return Process::env($environment)->run(['sh', $script])->throw()->output();
    }

    /**
     * The lines of the output, its first line first and the paths after it in order.
     *
     * @param  string  $output
     * @return list<string>
     */
    private function sortedLinesOf(string $output): array
    {
        $lines = explode("\n", trim($output));
        $paths = array_slice($lines, 1);

        sort($paths);

        return [$lines[0], ...$paths];
    }

    /**
     * Gives every actor a folder of its own that began with the named files.
     */
    private function giveFolderOf(string $startKey): void
    {
        $mounts = [Mount::readOnly('copy', '/projects/copy')];
        $folder = new WorkingFolder('/projects/copy', $mounts, startKey: new Some($startKey));

        $this->mock(WorkingFolderReader::class)->shouldReceive('readableFolderOf')->andReturn(new Some($folder));
    }

    /**
     * A ready project with the signed-in actor's prepared checkout of its own folder.
     */
    private function readyCheckout(): void
    {
        $project = $this->readyProject();
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);

        $confirmData = PreparedCheckoutData::from([
            'commit' => str_repeat('a', 40),
            'branch' => 'main',
        ]);

        $this->confirmCheckout($checkout, $confirmData);
    }
}
