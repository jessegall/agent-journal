<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Publishing;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Models\User;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\DeletePlugin\DeletePluginCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Mcp\PluginToolExtension;
use Domain\Plugins\Publishing\PluginSkillSource;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Storage\TestStorage;

#[TestSubject(PluginSkillSource::class)]
final class PluginSkillSourceTest extends EngineTestCase
{
    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string CHECKOUT = '01JCHECKOUTAAAAAAAAAAAAAAA';

    /**
     * @var Option<string>
     */
    private Option $workingCheckout;

    /**
     * @var Option<string>
     */
    private Option $workingProject;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // Releases of this test alone, as the folder the journal keeps them in outlives a test.
        config(['plugins.releases_folder' => base_path(TestStorage::temporaryFile('releases', 'folder'))]);
    }

    public function test_the_skill_reaches_the_agent_only_in_the_project_and_checkout_it_is_on_for_until_revoked(): void
    {
        [$pluginId, $releaseId, $agent] = $this->switchedOnPlugin(self::shipped());

        $this->workingProject = new Some(self::PROJECT);
        $this->workingCheckout = new Some(self::CHECKOUT);

        $texts = array_column($this->filesOf($agent), 'text');

        $this->assertNotEmpty($texts);
        $this->assertStringContainsString('Line Counter', implode("\n", $texts));

        $this->workingCheckout = new Some('01JOTHERCHECKOUTAAAAAAAAAA');

        $this->assertSame([], $this->filesOf($agent));

        $this->workingProject = None::create();

        $this->assertSame([], $this->filesOf($agent));

        $this->workingProject = new Some(self::PROJECT);
        $this->workingCheckout = new Some(self::CHECKOUT);

        $this->dispatch(new RevokePluginReleaseCommand($pluginId, $releaseId));

        $this->assertSame([], $this->filesOf($agent));
    }

    public function test_one_agent_moving_to_another_project_loses_the_skill_and_gets_it_back_on_return(): void
    {
        [, , $agent] = $this->switchedOnPlugin(self::shipped());

        $this->workingProject = new Some('01JSECONDPROJECTAAAAAAAAAA');
        $this->workingCheckout = new Some('01JSECONDCHECKOUTAAAAAAAAA');

        $this->assertSame([], $this->filesOf($agent));

        $this->workingProject = new Some(self::PROJECT);
        $this->workingCheckout = new Some(self::CHECKOUT);

        $this->assertNotEmpty($this->filesOf($agent));
    }

    public function test_the_deleted_plugin_no_longer_supplies_skills_or_tools(): void
    {
        [$pluginId, , $agent] = $this->switchedOnPlugin(self::shipped());

        $this->workingProject = new Some(self::PROJECT);
        $this->workingCheckout = new Some(self::CHECKOUT);

        Queue::fake([DeleteCheckMemory::class]);

        $tools = $this->app->make(PluginToolExtension::class);

        $this->assertNotEmpty($this->filesOf($agent));
        $this->assertNotEmpty($tools->tools());

        $this->dispatch(new DeletePluginCommand($pluginId));

        $this->assertSame([], $this->filesOf($agent));
        $this->assertSame([], $tools->tools());
    }

    public function test_each_skill_of_a_plugin_gets_a_folder_of_its_own_that_names_the_plugin(): void
    {
        $this->importPackage(['skills/tools.md', 'skills/flow.md', 'skills/tools-errors.md']);

        $source = StagePluginReleaseData::new(PluginSourceType::Folder, 'tools');
        [, , $agent] = $this->switchedOnPlugin($source);

        $this->workingProject = new Some(self::PROJECT);
        $this->workingCheckout = new Some(self::CHECKOUT);

        $paths = array_map(static fn (AgentFile $file): string => $file->path->relative, $this->filesOf($agent));

        $this->assertSame(
            ['skills/tools/SKILL.md', 'skills/tools-flow/SKILL.md', 'skills/tools-errors/SKILL.md'],
            $paths,
        );
    }

    /**
     * The source of the package the journal ships.
     */
    private static function shipped(): StagePluginReleaseData
    {
        config(['plugins.imports_folder' => base_path('domain/Plugins/tests/Fixtures/imports')]);

        return StagePluginReleaseData::new(PluginSourceType::Folder, 'line-counter');
    }

    /**
     * Puts a package with the key tools and the files in the imports folder.
     *
     * @param  list<string>  $files
     */
    private function importPackage(array $files): void
    {
        $imports = Storage::fake('imports')->path('');

        $manifest = [
            'key' => 'tools',
            'version' => '1.0.0',
            'files' => $files,
            'permissions' => ['skills.publish'],
        ];

        config(['plugins.imports_folder' => rtrim($imports, '/')]);

        Storage::disk('imports')->put('tools/manifest.json', (string) json_encode($manifest));

        foreach ($files as $path) {
            Storage::disk('imports')->put("tools/{$path}", "Text of {$path}");
        }
    }

    /**
     * The files the source gives the agent now.
     *
     * @param  User  $agent
     * @return list<AgentFile>
     */
    private function filesOf(User $agent): array
    {
        $files = $this->app->make(PluginSkillSource::class)->filesFor(PublicationRequest::of($agent));

        return iterator_to_array($files, false);
    }

    /**
     * The plugin of the source staged, approved and switched on for the project in its checkout by an owner, and an actor
     * whose working project and checkout the test sets.
     *
     * @param  StagePluginReleaseData  $source
     * @return array{string, string, User}
     */
    private function switchedOnPlugin(StagePluginReleaseData $source): array
    {
        $owner = $this->actingOwner();

        $this->workingProject = None::create();
        $this->workingCheckout = None::create();

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturn(new Collection([$this->createStub(ProjectContract::class)]));
        $projects->method('exists')->willReturn(true);

        $this->app->instance(ProjectsApi::class, $projects);

        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturnCallback(fn (): Option => $this->workingProject);
        $working->method('checkoutOf')->willReturnCallback(fn (): Option => $this->workingCheckout);

        $this->app->instance(WorkingProjectReader::class, $working);

        $release = $this->dispatch(new StagePluginReleaseCommand($source));
        $pluginId = $release->pluginId;

        $this->dispatch(new ApprovePluginReleaseCommand($pluginId, $release->id, $release->digest));
        $this->dispatch(new SwitchPluginOnCommand($pluginId, $release->id, self::PROJECT, 0, new Some(self::CHECKOUT)));

        return [$pluginId, $release->id, $owner];
    }
}
