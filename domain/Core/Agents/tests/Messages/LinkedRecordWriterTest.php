<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Messages\LinkedRecordWriter;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(LinkedRecordWriter::class)]
final class LinkedRecordWriterTest extends EngineTestCase
{
    public function test_a_link_to_a_record_whose_domain_is_off_is_left_out(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()]);
        $model = $inboxes->findOrFail($inbox->id);
        $source = RecordReference::of($model)->toText();

        $this->dispatch(new CreateLinkCommand($source, 'switched-off:01JAAAAAAAAAAAAAAAAAAAAAAA'));

        $line = $this->app->make(LinkedRecordWriter::class)->lineOf($model, $this->actor());

        $this->assertSame('', $line);
    }

    public function test_a_linked_record_the_reader_may_not_see_is_left_out(): void
    {
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$reader]);
        $hidden = $inboxes->create(CreateInboxData::from(['label' => 'Private']), [$this->newActor()]);
        $model = $inboxes->findOrFail($inbox->id);
        $source = RecordReference::of($model)->toText();
        $target = RecordReference::of($inboxes->findOrFail($hidden->id))->toText();

        $this->dispatch(new CreateLinkCommand($source, $target));

        $line = $this->app->make(LinkedRecordWriter::class)->lineOf($model, $reader);

        $this->assertSame('', $line);
    }

    public function test_a_linked_record_the_reader_may_see_is_named(): void
    {
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$reader]);
        $shared = $inboxes->create(CreateInboxData::from(['label' => 'Shared']), [$reader]);
        $model = $inboxes->findOrFail($inbox->id);
        $source = RecordReference::of($model)->toText();
        $target = RecordReference::of($inboxes->findOrFail($shared->id))->toText();

        $this->dispatch(new CreateLinkCommand($source, $target));

        $line = $this->app->make(LinkedRecordWriter::class)->lineOf($model, $reader);

        $this->assertStringContainsString($shared->id, $line);
    }
}
