<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use Domain\Projects\Http\StoredProjectChoiceSource;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(StoredProjectChoiceSource::class)]
final class StoredProjectChoiceSourceTest extends EngineTestCase
{
    use SeedsLinks;
    use SeedsStorage;

    public function test_a_project_linked_to_a_user_machine_without_a_copy_starts_its_chat_from_its_folder(): void
    {
        $actor = $this->actor();

        $this->readyProject();

        [$local, $code] = $this->waitingProject($actor, '/projects/local');

        $this->sendReport($local, $code);

        $choice = new StoredProjectChoiceSource()->choicesFor($actor)[1];

        $this->assertSame($local->id, $choice->option->value);
        $this->assertFalse($choice->option->isUnavailable);
        $this->assertSame(__('projects.choices.source.machine', ['folder' => '~/journal']), $choice->option->note);
        $this->assertSame(Icon::Laptop, $choice->option->icon);
        $this->assertSame("cd '/Users/someone/journal' && journal", $choice->startCommand->get());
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
