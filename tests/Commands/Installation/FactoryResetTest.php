<?php

declare(strict_types=1);

namespace Tests\Commands\Installation;

use App\Installation\Commands\FactoryReset\FactoryResetCommand;
use App\Installation\Exceptions\FactoryResetRefused;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\File;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner asks for a factory reset by typing the confirmation sentence: the request the updater carries out is left
 * in the installation folder, and any other words leave nothing.
 */
#[TestsCommand(FactoryResetCommand::class)]
final class FactoryResetTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    public function test_the_confirmation_sentence_leaves_the_request_for_the_updater(): void
    {
        $project = $this->useTemporaryFolderFor(RootFolder::Project);
        $this->journal->owner();

        $this->journal->asOwner(new FactoryResetCommand(FactoryResetCommand::CONFIRMATION));

        $this->assertFileExists($project.'/'.config('journal.installation.factory_reset'));
    }

    public function test_other_words_are_refused_and_leave_no_request(): void
    {
        $project = $this->useTemporaryFolderFor(RootFolder::Project);
        $this->journal->owner();

        $this->assertThrows(
            fn () => $this->journal->asOwner(new FactoryResetCommand('reset')),
            FactoryResetRefused::class,
        );
        $this->assertFalse(File::exists($project.'/'.config('journal.installation.factory_reset')));
    }
}
