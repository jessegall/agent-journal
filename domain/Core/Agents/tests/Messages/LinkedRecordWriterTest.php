<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Messages\LinkedRecordWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;

#[Tests(LinkedRecordWriter::class)]
final class LinkedRecordWriterTest extends EngineTestCase
{
    public function test_a_link_to_a_record_whose_domain_is_off_is_left_out(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$this->actor()]);
        $source = RecordReference::to(Inbox::class, $inbox->id)->toText();

        $this->dispatch(new CreateLinkCommand($source, 'switched-off:01JAAAAAAAAAAAAAAAAAAAAAAA'));

        $line = $this->app->make(LinkedRecordWriter::class)->lineOf($inbox->id);

        $this->assertTrue($line->isEmpty());
    }

    public function test_a_linked_record_of_another_actor_is_named(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$this->actor()]);
        $other = $inboxes->create(label: 'Private', members: [$this->newActor()]);
        $source = RecordReference::to(Inbox::class, $inbox->id)->toText();
        $target = RecordReference::to(Inbox::class, $other->id)->toText();

        $this->dispatch(new CreateLinkCommand($source, $target));

        $line = $this->app->make(LinkedRecordWriter::class)->lineOf($inbox->id);

        $this->assertStringContainsString($other->id, $line->get());
    }
}
