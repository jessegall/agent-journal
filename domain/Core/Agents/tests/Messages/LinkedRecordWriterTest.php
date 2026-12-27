<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Messages\LinkedRecordWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkedRecordWriter::class)]
final class LinkedRecordWriterTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_link_to_a_record_whose_domain_is_off_is_left_out(): void
    {
        $inbox = $this->openInbox('Talk', [$this->actor()]);
        $source = RecordReference::to(Inbox::class, $inbox->id)->toText();

        $this->dispatch(new CreateLinkCommand($source, 'switched-off:01JAAAAAAAAAAAAAAAAAAAAAAA'));

        $line = $this->app->make(LinkedRecordWriter::class)->referencesOf($inbox->id);

        $this->assertTrue($line->isEmpty());
    }

    public function test_the_records_it_is_about_are_named_by_their_reference_and_other_inboxes_are_not(): void
    {
        $inbox = $this->openInbox('Talk', [$this->actor()]);
        $other = $this->openInbox('Private', [$this->newActor()]);
        $agent = Agent::query()->forActorIds([$this->agentActor()->actorId()])->sole();
        $source = RecordReference::to(Inbox::class, $inbox->id)->toText();
        $about = RecordReference::of($agent)->toText();

        $this->dispatch(new CreateLinkCommand($source, RecordReference::to(Inbox::class, $other->id)->toText()));
        $this->dispatch(new CreateLinkCommand($source, $about));

        $references = $this->app->make(LinkedRecordWriter::class)->referencesOf($inbox->id);

        $this->assertStringStartsWith("{$about} \"", $references->get());
        $this->assertStringNotContainsString($other->id, $references->get());
    }
}
