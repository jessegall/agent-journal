<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\AddProject\AddGithubRepositoryPreviewPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddGithubRepositoryPreviewPage::class)]
final class AddGithubRepositoryPreviewPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_chosen_repository_shows_in_the_dialog_and_its_clone_goes_on_to_the_dialog_s_wait(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->get(route('projects.add.github.preview', ['repository' => self::READABLE_REPOSITORY]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('dialog/Index')
                ->where('dialog.title', __('projects.add_project_dialog.title'))
                ->where('preview.repository', self::READABLE_REPOSITORY)
                ->where('layout.back.href', route('projects.add.github.repositories').'?back=1')
                ->where('connectingHref', route('projects.add.github.connecting', absolute: false)));
    }
}
