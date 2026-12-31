<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\Some;
use Domain\Plugins\Http\Controllers\StagePluginReleaseController;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\ListsIncludedPlugins;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(StagePluginReleaseController::class)]
final class StagePluginReleaseControllerTest extends PluginPageTestCase
{
    use ListsIncludedPlugins;
    use StagesPluginReleases;

    public function test_an_included_plugin_goes_to_its_review(): void
    {
        $this->includes();

        $this->gitPrints("{$this->printedLineCounter()}result\tstaged\n");

        $response = $this->post(route('plugins.releases.store'), [
            'source' => 'shipped',
            'location' => 'line-counter',
        ]);

        $release = Plugin::query()->sole()->releases()->sole();

        $response->assertRedirect(route('plugins.releases.show', [$release->plugin_id, $release->id]));
        $this->assertTrue($release->isStaged());
    }

    /**
     * Has the Git container print the text.
     */
    private function gitPrints(string $printed): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturn(new ContainerResult(new Some(0), $printed));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    public function test_a_repository_needs_a_branch_or_a_commit_and_the_commit_may_be_left_out(): void
    {
        $source = [
            'source' => 'git',
            'location' => 'https://git.example.com/tools/plugin',
            'commit' => '',
        ];

        $this->post(route('plugins.releases.store'), $source)->assertSessionHasErrors([
            'revision' => __('plugins.add.revision_needed'),
        ]);

        $this->gitPrints("{$this->printedLineCounter()}result\tstaged\n");

        $this->post(route('plugins.releases.store'), [
            ...$source,
            'revision' => 'main',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $release = Plugin::query()->sole()->releases()->sole();

        $this->assertSame('0123456789abcdef0123456789abcdef01234567', $release->commit->getOrElse(''));
        $this->assertSame('main', $release->source_revision->getOrElse(''));
    }

    public function test_a_list_where_the_source_belongs_is_refused_in_words(): void
    {
        $this->post(route('plugins.releases.store'), [
            'source' => ['git'],
            'location' => 'https://git.example.com/tools/plugin',
        ])->assertSessionHasErrors('source');

        $this->assertSame(0, Plugin::query()->count());
    }

    public function test_a_refused_source_goes_back_with_why_and_stages_nothing(): void
    {
        $this->from('/plugins/add/folder')
            ->post(route('plugins.releases.store'), [
                'source' => 'folder',
                'location' => '../secrets',
            ])
            ->assertRedirect('/plugins/add/folder');

        $this->get('/plugins/add/folder')->assertInertia(fn (AssertableInertia $page) => $page
            ->hasFlash('pluginRefusal.title', __('plugins.refusals.folder_refused'))
            ->etc());

        $this->assertSame(0, Plugin::query()->count());
    }

    public function test_someone_who_does_not_own_the_journal_stages_nothing(): void
    {
        $this->signIn($this->newActor());

        $this->post(route('plugins.releases.store'), [
            'source' => 'shipped',
            'location' => 'line-counter',
        ])
            ->assertNotFound();

        $this->assertSame(0, Plugin::query()->count());
    }
}
