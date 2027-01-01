<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ProposeImageTool\ProposeImageToolCommand;
use Domain\Toolkits\Enums\ImageProposalStatus;
use Domain\Toolkits\Events\ToolkitImageProposed;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Validation\ValidationException;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProposeImageToolCommand::class)]
final class ProposeImageToolTest extends EngineTestCase
{
    use ProposesImageTools;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->importCatalogue('two-steps');
    }

    public function test_the_lines_of_an_agent_are_in_no_image_and_no_catalogue_before_a_user_approves(): void
    {
        $image = $this->createImage('Web tools', ['demo-kit']);
        $entries = ToolkitEntry::query()->count();

        $agent = $this->agentActor();

        $this->recordEvents();

        $proposal = $this->propose($agent, $image);

        $this->assertTrue($proposal->status->is(ImageProposalStatus::Waiting));
        $this->assertSame(self::LINES, $proposal->lines);
        $this->assertSame(['demo-kit'], $this->storedImage($image)->toolkits);
        $this->assertSame($entries, ToolkitEntry::query()->count());
        $this->assertRaised(ToolkitImageProposed::class);
    }

    public function test_a_text_with_a_sign_a_reader_cannot_see_is_refused(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();

        $texts = [
            ['RUN true'."\u{202E}", 'rsync'],
            ['RUN tr'."\u{200B}".'ue', 'rsync'],
            ['RUN true', 'rs'."\u{FEFF}".'ync'],
            ['RUN true', "rsync\nmore"],
        ];

        foreach ($texts as [$lines, $name]) {
            $this->assertThrows(fn () => $this->propose($agent, $image, $lines, $name), ValidationException::class);
        }

        $this->assertTrue($this->propose($agent, $image, "RUN true \\\n\t&& true")->isWaiting());
    }

    public function test_lines_and_a_check_of_an_agent_hold_plain_signs_and_only_add_to_the_image(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();

        $this->assertThrows(
            fn () => $this->propose($agent, $image, 'RUN curl https://g'."\u{0456}".'thub.com'),
            ValidationException::class,
        );
        $this->assertThrows(fn () => $this->propose($agent, $image, 'FROM alpine'), ToolkitRefused::class);
    }

    public function test_a_later_change_of_the_same_tool_replaces_the_one_that_waits(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();

        $first = $this->propose($agent, $image);
        $second = $this->propose($agent, $image, 'RUN apt-get install -y rsync openssh-client');

        $this->assertTrue($first->refresh()->status->is(ImageProposalStatus::Replaced));
        $this->assertTrue($second->isWaiting());
    }

    public function test_only_so_many_of_one_agent_wait(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();

        foreach (range(1, ToolkitImageProposal::WAITING_LIMIT) as $number) {
            $this->propose($agent, $image, name: "tool-{$number}");
        }

        $this->assertThrows(fn () => $this->propose($agent, $image, name: 'one-more'), ToolkitRefused::class);
    }
}
