<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Installers;

use App\Engine\Options\Option;
use Domain\Projects\Installers\GivenProjectFolderInstaller;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GivenProjectFolderInstaller::class)]
final class GivenProjectFolderInstallerTest extends EngineTestCase
{
    use SeedsLinks;

    private const string FOLDER = '/Users/someone/atlas';

    public function test_a_given_folder_gets_a_script_with_the_code_its_project_waits_on(): void
    {
        [$project] = $this->waitingProject($this->actor(), self::FOLDER);

        $script = $this->scriptFor($project)->getOrThrow(new \LogicException('No script for the given folder.'));

        $code = $this->linkOf($project)->oneTimeCode()->get();

        $this->assertStringContainsString("CODE='{$code}'", $script);
    }

    public function test_a_folder_that_is_linked_already_gets_no_script(): void
    {
        [$project, $code] = $this->waitingProject($this->actor(), self::FOLDER);

        $this->sendReport($project, $code, self::FOLDER);

        $this->assertTrue($this->scriptFor($project)->isEmpty());
    }

    public function test_a_folder_another_project_is_linked_to_gets_no_script(): void
    {
        $actor = $this->actor();

        [$first, $code] = $this->waitingProject($actor, self::FOLDER);
        [$second] = $this->waitingProject($actor, self::FOLDER);

        $this->sendReport($first, $code, self::FOLDER);

        $this->assertTrue($this->scriptFor($second)->isEmpty());
    }

    public function test_an_unknown_grant_gets_no_script(): void
    {
        $installer = $this->app->make(GivenProjectFolderInstaller::class);

        $this->assertTrue($installer->scriptForGrant('01jgr4ntaaaaaaaaaaaaaaaaaa')->isEmpty());
    }

    /**
     * The script for the grant of the project's folder, which is the id of its storage.
     *
     * @param  Project  $project
     * @return Option<string>
     */
    private function scriptFor(Project $project): Option
    {
        $grantId = $project->storages()->firstOrFail()->id;

        return $this->app->make(GivenProjectFolderInstaller::class)->scriptForGrant($grantId);
    }
}
