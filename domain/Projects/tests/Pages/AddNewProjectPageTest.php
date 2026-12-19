<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Pages\AddProject\AddNewProjectPage;
use Domain\Projects\Http\Requests\CreateNewProjectRequest;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddNewProjectPage::class)]
final class AddNewProjectPageTest extends EngineTestCase
{
    public function test_the_dialog_step_asks_a_name_and_posts_it_to_create_the_project(): void
    {
        $this->actor();

        $this->get(route('projects.add.new'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.title', __('projects.pages.setups.new.title'))
            ->where('layout.primary.label', __('projects.pages.setups.new.create_label'))
            ->where('form.nameLabel', __('projects.pages.setups.new.name_label'))
            ->where('createHref', route('projects.new.store'))
            ->where(
                'createdHref',
                route('projects.add.connected', ['project' => CreateNewProjectRequest::MADE_RECORD], absolute: false),
            )
            ->where('body.path', 'components/setups/NewProjectStep')
            ->etc());
    }

    public function test_the_add_project_dialog_and_new_chat_offer_a_new_project(): void
    {
        $this->actor();

        $this->get(route('projects.add'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'addProject.options',
                fn (Collection $options): bool => $options->contains('href', route('projects.add.new')),
            )
            ->etc());

        $this->get(route('chats.new'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'form.projects',
                fn (Collection $choices): bool => $choices->contains('option.href', route('projects.add.new')),
            )
            ->etc());
    }
}
