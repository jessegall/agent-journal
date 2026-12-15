<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Events\ProjectLinkUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsLinks;

#[CommandTest(LinkProjectFolderCommand::class)]
final class LinkProjectFolderTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_report_waits_for_the_owner_and_links_nothing_yet(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->recordEvents();

        $this->sendReport($project, $code);

        $link = $this->linkOf($project);

        $this->assertSame(ProjectLinkStatus::Reported, $link->status);

        $this->assertSame([
            'laptop',
            '/Users/someone/journal',
        ], [
            $link->report_machine->get(),
            $link->report_folder->get(),
        ]);

        $this->assertTrue($link->folder->isEmpty());
        $this->assertTrue($link->key()->isEmpty());
        $this->assertRaised(ProjectLinkUpdated::class);
    }

    public function test_a_second_report_with_the_same_code_is_refused(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->expectExceptionObject(ProjectRefused::linkCodeRefused());

        $this->sendReport($project, $code, '/Users/someone/other');
    }

    public function test_a_wrong_code_is_refused(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectException(ProjectRefused::class);

        $this->sendReport($project, str_repeat('0', 64));
    }

    public function test_a_code_that_ran_out_is_refused(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->travel(11)->minutes();

        $this->expectException(ProjectRefused::class);

        $this->sendReport($project, $code);
    }
}
