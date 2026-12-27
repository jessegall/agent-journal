<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Commands\OpenProjectBundle\OpenProjectBundleCommand;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeProjectCopyCommand::class)]
final class ChangeProjectCopyTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_new_copies_keep_the_prepare_command_and_reserve_private_files_separately(): void
    {
        $old = $this->branchBundle();
        $data = ChangeProjectCopyData::validateAndCreate([
            'alsoSend' => ['.env', 'config/local.json'],
            'prepareCommand' => 'composer install',
        ]);
        $this->dispatch(new ChangeProjectCopyCommand($old->projectId, $data));
        $project = Project::query()->whereKey($old->projectId);
        $next = OpenProjectBundleData::new($old->sourceRunId, $old->readerRunId, 'journal/other', BundleSource::Terminal);

        $branch = $this->dispatch(new OpenProjectBundleCommand($old->projectId, $next));
        $private = ProjectBundle::queryUnder($project)->whereKey($branch->extrasBundleId->get())->firstOrFail();

        $this->assertTrue($old->prepareCommand->isEmpty());
        $this->assertSame('composer install', $branch->prepareCommand->get());
        $this->assertSame([], $branch->privatePaths);
        $this->assertSame(['.env', 'config/local.json'], $private->private_paths);
        $this->assertSame($old->readerRunId, $private->reader_run_id);
    }

    public function test_a_file_outside_the_copy_cannot_be_chosen(): void
    {
        $this->expectException(ValidationException::class);

        ChangeProjectCopyData::validateAndCreate(['alsoSend' => ['sub/../../private']]);
    }
}
