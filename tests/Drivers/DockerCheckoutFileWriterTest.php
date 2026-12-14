<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerCheckoutFileWriter;
use App\Engine\Projects\Contracts\CheckoutFileWriter;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

#[Tests(DockerCheckoutFileWriter::class)]
final class DockerCheckoutFileWriterTest extends EngineTestCase
{
    use SeedsStorage;

    private const string RULES = "#Rules\nWork-in-small-steps.\n";

    public function test_the_file_is_written_in_the_agents_folder_seen_writable_from_a_text_handed_in_read_only(): void
    {
        $actor = $this->actor();

        $this->readyCheckout();

        $docker = $this->agentsDocker();

        $docker->output = "written\n";

        $this->app->make(CheckoutFileWriter::class)->replace($actor, 'CLAUDE.md', hash('sha256', ''), self::RULES);

        $writer = $docker->startedContainers[0];

        $this->assertSame('/projects/atlas', $writer->mounts[0]->source);
        $this->assertFalse($writer->mounts[0]->isReadOnly);
        $this->assertTrue($writer->mounts[1]->isReadOnly);
        $this->assertSame('replace', $writer->environment['MODE']);
        $this->assertSame(hash('sha256', ''), $writer->environment['SEEN_HASH']);
        $this->assertDirectoryDoesNotExist($writer->mounts[1]->source);
    }

    public function test_a_file_changed_since_it_was_read_is_refused(): void
    {
        $actor = $this->actor();

        $this->readyCheckout();

        $docker = $this->agentsDocker();

        $docker->output = "changed\n";

        $this->expectExceptionObject(CheckoutFileRefused::changed('CLAUDE.md'));

        $this->app->make(CheckoutFileWriter::class)->replace($actor, 'CLAUDE.md', hash('sha256', ''), self::RULES);
    }

    public function test_an_actor_without_a_folder_on_the_server_writes_nothing(): void
    {
        $actor = $this->actor();

        $this->agentsDocker();

        $this->expectExceptionObject(CheckoutFileRefused::noFolder());

        $this->app->make(CheckoutFileWriter::class)->replace($actor, 'CLAUDE.md', hash('sha256', ''), self::RULES);
    }

    public function test_the_script_replaces_a_file_only_when_it_holds_what_was_read_and_never_through_a_link_out(): void
    {
        $folder = sys_get_temp_dir().'/checkout-'.Str::random(8);
        $incoming = "{$folder}-incoming";

        File::ensureDirectoryExists($folder);

        File::put($incoming, self::RULES);
        File::put("{$folder}/CLAUDE.md", 'old');

        symlink('/etc/hostname', "{$folder}/AGENTS.md");

        $this->assertSame('changed', $this->writerPrints($folder, $incoming, 'CLAUDE.md', hash('sha256', 'other')));
        $this->assertSame('old', File::get("{$folder}/CLAUDE.md"));
        $this->assertSame('written', $this->writerPrints($folder, $incoming, 'CLAUDE.md', hash('sha256', 'old')));
        $this->assertSame(self::RULES, File::get("{$folder}/CLAUDE.md"));
        $this->assertSame('written', $this->writerPrints($folder, $incoming, '.claude/CLAUDE.md', hash('sha256', '')));
        $this->assertSame(self::RULES, File::get("{$folder}/.claude/CLAUDE.md"));
        $this->assertSame('outside', $this->writerPrints($folder, $incoming, 'AGENTS.md', hash('sha256', '')));
    }

    /**
     * What the script printed for a replace of the file.
     */
    private function writerPrints(string $folder, string $incoming, string $file, string $seenHash): string
    {
        $script = base_path('app/Drivers/resources/checkout-files/checkout-files.sh');

        $environment = [
            'CHECKOUT' => $folder,
            'MODE' => 'replace',
            'FILE' => $file,
            'SEEN_HASH' => $seenHash,
            'INCOMING' => $incoming,
        ];

        return trim(Process::env($environment)->run(['sh', $script])->throw()->output());
    }

    /**
     * A ready project with the signed-in actor's prepared checkout of its own folder.
     */
    private function readyCheckout(): void
    {
        $project = $this->readyProject();
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);
        $confirmData = ConfirmProjectCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->dispatch(new ConfirmProjectCheckoutCommand($project->id, $checkout->id, $checkout->operation_id, $checkout->generation, $confirmData));
    }
}
