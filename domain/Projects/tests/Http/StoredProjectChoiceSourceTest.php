<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Http\StoredProjectChoiceSource;
use Domain\Projects\Tests\Support\ChoosesLinkActions;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(StoredProjectChoiceSource::class)]
final class StoredProjectChoiceSourceTest extends EngineTestCase
{
    use ChoosesLinkActions;
    use SeedsLinks;
    use SeedsStorage;

    public function test_a_project_linked_to_a_user_machine_without_a_copy_is_unusable_with_its_note(): void
    {
        $actor = $this->actor();

        $ready = $this->readyProject();

        [$local, $code] = $this->waitingProject($actor, '/projects/local');

        $this->sendReport($local, $code);

        $this->dispatch($this->linkChoice($local->id, ProjectLinkChoice::Confirm));

        $source = new StoredProjectChoiceSource();
        $unusable = $source->unusableFor($actor);

        $choices = $source->choicesFor($actor);

        $this->assertCount(1, $unusable);
        $this->assertSame($local->id, $unusable[0]->option->value);
        $this->assertTrue($unusable[0]->option->isUnavailable);
        $this->assertSame(__('projects.choices.local_note'), $unusable[0]->option->note);
        $this->assertSame(Icon::Laptop, $unusable[0]->option->icon);
        $this->assertCount(1, $choices);
        $this->assertSame($ready->id, $choices[0]->option->value);
    }

    public function test_a_project_in_a_server_folder_says_where_it_is_and_offers_both_workspaces(): void
    {
        $actor = $this->actor();

        $this->readyProject('/projects/atlas');

        $choice = new StoredProjectChoiceSource()->choicesFor($actor)[0];

        $this->assertSame(__('projects.choices.source.server', ['folder' => '/projects/atlas']), $choice->option->note);
        $this->assertSame(Icon::Project, $choice->option->icon);
        $this->assertTrue($choice->isFolderOffered);
        $this->assertTrue($choice->isCopyOffered);
    }

    public function test_the_connect_option_opens_the_add_project_dialog(): void
    {
        $option = new StoredProjectChoiceSource()->connectOption();

        $this->assertSame(route('projects.add'), $option->option->href);
        $this->assertSame(__('projects.choices.connect_label'), $option->option->label);
        $this->assertSame(__('projects.choices.connect_line'), $option->option->note);
    }
}
