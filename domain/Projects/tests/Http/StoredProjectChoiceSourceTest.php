<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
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

        $this->assertCount(1, $unusable);
        $this->assertSame($local->id, $unusable[0]->value);
        $this->assertTrue($unusable[0]->isUnavailable);
        $this->assertSame(__('projects.choices.local_note'), $unusable[0]->note);
        $this->assertSame([$ready->id], array_column($source->choicesFor($actor), 'value'));
    }

    public function test_the_connect_option_opens_the_add_project_dialog(): void
    {
        $option = new StoredProjectChoiceSource()->connectOption();

        $this->assertSame(route('projects.add'), $option->href);
        $this->assertSame(__('projects.choices.connect_label'), $option->label);
    }
}
