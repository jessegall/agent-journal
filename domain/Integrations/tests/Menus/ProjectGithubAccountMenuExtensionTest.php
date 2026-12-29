<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Menus;

use App\Http\Data\DialogReferenceData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Http\Menus\ProjectGithubAccountMenuExtension;
use Domain\Integrations\Jobs\ChooseAccountForProject;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectGithubAccountMenuExtension::class)]
final class ProjectGithubAccountMenuExtensionTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_form_starts_with_the_account_in_use_and_gives_the_project_another(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $inUse = ProjectGithubAccount::query()->forProject($projectId)->sole()->account_id->get();
        $second = $this->namedAccount($this->current()->actor(), 'Build checker', 'a-second-fake-token');
        $form = $this->formsOf($projectId)[0];
        $field = $form['fields'][0];

        $this->assertSame($inUse, $field['value']);
        $this->assertEqualsCanonicalizing([$inUse, $second->id], array_column($field['options'], 'value'));

        $this->post($form['url'], ['account' => $second->id])->assertRedirect();

        Bus::assertDispatched(
            ChooseAccountForProject::class,
            static fn (ChooseAccountForProject $job): bool => $job->accountId === $second->id,
        );
    }

    public function test_a_project_on_no_repository_of_github_and_a_user_without_an_account_get_no_choice(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $plain = $this->publishableProject();

        $this->assertSame([], $this->formsOf($plain->id));

        $this->asActor($this->newActor(), fn () => $this->assertSame([], $this->formsOf($projectId)));
    }

    /**
     * The forms that choose the GitHub connection in the project's menu.
     *
     * @param  string  $projectId
     * @return list<array<string, mixed>>
     */
    private function formsOf(string $projectId): array
    {
        $request = new MenuRequest(RecordMenu::KEY, "project:{$projectId}", $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray();
        $key = DialogReferenceData::to(ChooseProjectGithubAccountCommand::class)->key;

        return array_values(array_filter(
            $menu['forms'],
            static fn (array $form): bool => $form['dialog']['key'] === $key,
        ));
    }
}
