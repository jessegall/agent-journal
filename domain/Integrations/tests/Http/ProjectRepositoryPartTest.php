<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Data\DialogReferenceData;
use App\Http\Enums\StateTone;
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Http\ProjectRepositoryPart;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Commands\NoteImportCommit\NoteImportCommitCommand;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectRepositoryPart::class)]
final class ProjectRepositoryPartTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_clone_that_failed_says_why_and_offers_to_clone_again(): void
    {
        $failed = $this->failedImport();

        $this->showsPageOf($failed, fn (AssertableInertia $page) => $page
            ->where('sections.state.label', __('projects.page.import.state.failed'))
            ->has('sections.notices', 1)
            ->where('sections.notices.0.tone', StateTone::Danger->value)
            ->where('sections.notices.0.text', __('integrations.clone.commit_gone'))
            ->where('sections.notices.0.actions.0.label', __('projects.page.import.again'))
            ->where('sections.ways', [])
            ->where('sections.removal.rows.0.line', __('projects.page.removal.nothing_lost')));
    }

    public function test_a_project_being_cloned_shows_only_what_is_brought_in(): void
    {
        $failed = $this->failedImport();

        $this->dispatch(new RetryProjectImportCommand($failed->projectId->get()));

        $this->showsPageOf($failed, fn (AssertableInertia $page) => $page
            ->where('sections.state.label', __('projects.page.import.state.coming'))
            ->has('sections.notices', 1)
            ->where('sections.notices.0.tone', StateTone::Busy->value)
            ->where('sections.notices.0.text', str_contains(?, self::READABLE_BRANCH))
            ->missing('sections.files')
            ->missing('sections.agents')
            ->where('sections.ways', []));
    }

    public function test_a_cloned_project_shows_the_repository_with_the_branch_and_commit_it_came_from(): void
    {
        $failed = $this->failedImport();
        $fill = $this->dispatch(new RetryProjectImportCommand($failed->projectId->get()));

        $newest = RepositoryImport::query()->forFill($fill->id)->firstOrFail();

        $this->dispatch(new NoteImportCommitCommand($newest->id, self::READABLE_COMMIT));

        $again = $newest->refresh();
        $commit = $again->shortCommit()->get();

        $this->completeImport($again->asResource());

        $this->showsPageOf($failed, fn (AssertableInertia $page) => $page
            ->where('sections.notices', [])
            ->where('sections.files.rows', [])
            ->where('sections.files.places', fn (Collection $places): bool => $places->contains(
                static fn (array $place): bool => $place['key'] === 'repository'
                    && $place['commit']['branch'] === self::READABLE_BRANCH
                    && $place['commit']['commit'] === $commit
                    && str_starts_with($place['actions'][0]['href'], 'https://github.com/'),
            ))
            ->where('sections.moments', fn (Collection $moments): bool => $moments->contains(
                'text',
                __('integrations.project_page.fetched_moment', ['branch' => self::READABLE_BRANCH]),
            )));
    }

    public function test_a_project_without_files_can_also_get_a_repository_from_github(): void
    {
        $this->actor();

        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));

        $this->get("/projects/{$empty->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.ways', fn (Collection $ways): bool => $ways->contains(
                'title',
                __('integrations.project_page.way.title'),
            )));
    }

    public function test_a_project_on_no_repository_can_be_published_from_the_empty_place_of_github(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->connectedAccount($this->actor());

        $project = $this->publishableProject();

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.files.places', fn (Collection $places): bool => $places->contains(
                static fn (array $place): bool => $place['key'] === 'repository'
                    && $place['isEmpty']
                    && $place['actions'][0]['dialog']['key']
                        === DialogReferenceData::to(CreateRepositoryPublicationCommand::class)->key,
            )));
    }

    public function test_a_project_names_its_github_connection_and_says_when_it_was_removed(): void
    {
        $failed = $this->failedImport();
        $second = $this->namedAccount($this->current()->actor(), 'Build checker', 'a-second-fake-token');

        $this->chooseAccount($second->id, $failed->projectId->get());

        $label = __('integrations.project_account.label');

        $this->showsPageOf($failed, fn (AssertableInertia $page) => $page
            ->where('sections.fields', fn (Collection $fields): bool => $fields->contains(
                static fn (array $field): bool => $field['label'] === $label && $field['value'] === 'Build checker',
            )));

        $this->dispatch(new DeleteIntegrationAccountCommand($second->id));

        $this->showsPageOf($failed, fn (AssertableInertia $page) => $page
            ->where('sections.fields', fn (Collection $fields): bool => ! $fields->contains('label', $label))
            ->where('sections.notices', fn (Collection $notices): bool => $notices->contains(
                static fn (array $notice): bool => $notice['title'] === __('integrations.project_account.gone_title')
                    && $notice['actions'][0]['dialog']['key']
                        === DialogReferenceData::to(ChooseProjectGithubAccountCommand::class)->key,
            )));
    }

    /**
     * Opens the page of the import's project and checks it.
     *
     * @param  RepositoryImportResource  $import
     * @param  callable(AssertableInertia): AssertableInertia  $check
     */
    private function showsPageOf(RepositoryImportResource $import, callable $check): void
    {
        $this->get(route('projects.show', $import->projectId->get()))->assertInertia($check);
    }
}
