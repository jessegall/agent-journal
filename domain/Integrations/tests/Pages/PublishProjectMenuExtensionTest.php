<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Http\Menus\PublishProjectMenuExtension;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PublishProjectMenuExtension::class)]
final class PublishProjectMenuExtensionTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_project_the_journal_keeps_offers_publish_to_github_with_its_form(): void
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();
        $menu = $this->menuOf($project->id);

        $form = collect($menu['forms'])->firstWhere(
            'dialog.key',
            DialogReferenceData::to(CreateRepositoryPublicationCommand::class)->key,
        );

        $fields = collect($form['fields'])->keyBy('name');
        $needle = DialogReferenceData::to(CreateRepositoryPublicationCommand::class)->key;
        $haystack = array_column($menu['groups'], 'key');

        $this->assertContains(
            $needle,
            $haystack,
        );

        $this->assertSame(
            ReaderActionAddress::withoutRecord(CreateRepositoryPublicationCommand::class, ['project' => $project->id]),
            $form['url'],
        );

        $this->assertSame($account->id, $fields['account']['value']);
        $this->assertSame('garden-planner', $fields['name']['value']);
        $this->assertSame(RepositoryVisibility::Private->value, $fields['visibility']['value']);
    }

    public function test_sending_the_form_starts_the_publication_of_the_project(): void
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();

        $url = ReaderActionAddress::withoutRecord(
            CreateRepositoryPublicationCommand::class,
            ['project' => $project->id],
        );

        Queue::fake([PublishRepository::class]);

        $this->post($url, [
            'account' => $account->id,
            'name' => 'garden-planner',
            'visibility' => RepositoryVisibility::Public->value,
        ])->assertRedirect();

        $publication = RepositoryPublication::query()->runningFor($project->id)->option()->get();

        $this->assertSame('garden-planner', $publication->name);
        $this->assertSame(RepositoryVisibility::Public, $publication->visibility);
        Queue::assertPushed(PublishRepository::class);
    }

    public function test_a_project_with_a_repository_or_no_github_account_offers_no_publish_nor_the_account_of_another_user(): void
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $project = $this->publishableProject();
        $needle = DialogReferenceData::to(CreateRepositoryPublicationCommand::class)->key;
        $haystack = array_column($this->menuOf($project->id)['groups'], 'key');

        $this->assertNotContains(
            $needle,
            $haystack,
        );

        $this->connectedAccount($this->actor());

        $this->asActor($actor, fn () => $this->assertNotContains(
            DialogReferenceData::to(CreateRepositoryPublicationCommand::class)->key,
            array_column($this->menuOf($project->id)['groups'], 'key'),
        ));

        $this->connectedAccount($actor);

        $this->domain(ProjectsApi::class)->changeRemote($project->id, 'https://github.com/octo-test/elsewhere.git');

        $this->assertNotContains(
            DialogReferenceData::to(CreateRepositoryPublicationCommand::class)->key,
            array_column($this->menuOf($project->id)['groups'], 'key'),
        );
    }

    /**
     * The project's record menu as the page reads it.
     *
     * @param  string  $projectId
     * @return array<string, mixed>
     */
    private function menuOf(string $projectId): array
    {
        $request = new MenuRequest(RecordMenu::KEY, "project:{$projectId}", $this->current()->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray();
    }
}
