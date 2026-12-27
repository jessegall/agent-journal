<?php

declare(strict_types=1);

namespace Tests\Http\Dialogs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Commands\HandOverRecord\HandOverRecordCommand;
use App\Engine\Records\Commands\HandOverRecordsOf\HandOverRecordsOfCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Commands\ShareRecordWithOnly\ShareRecordWithOnlyCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\HandOverRecordDialog;
use App\Http\Dialogs\HandOverRecordsOfDialog;
use App\Http\Dialogs\ShareRecordDialog;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Sharing a record and handing it over from a page: who each dialog offers, and what choosing them does.
 */
#[TestSubject(ShareRecordDialog::class)]
final class ShareRecordDialogTest extends EngineTestCase
{
    use SeedsAssignments;

    private const string PAGE = '/documents';

    public function test_share_offers_each_agent_once_with_its_chat_but_not_the_one_that_has_the_record(): void
    {
        [$owner, $other] = $this->agentsInChats();
        $record = $this->documentOf($owner);

        $this->dispatch(new ShareRecordCommand($record, Audience::ofActor($other->actorId)));

        $content = $this->assertDialog(
            self::PAGE,
            DialogReferenceData::forRecord(ShareRecordDialog::class, $record),
            fn (AssertableInertia $page) => $page->where('dialog.line', 'Stock list')->where('dialog.takesSeveral', true),
        );

        $agents = array_find(
            $content['groups'],
            static fn (array $group): bool => $group['title'] === __('core.receivers.agents'),
        );

        $this->assertSame(
            [[$other->name, 'Delivery days', true]],
            array_map(static fn (array $one): array => [$one['label'], $one['detail'], $one['isChosen']], $agents['choices']),
        );
    }

    public function test_share_shows_who_finds_the_record_already_also_when_it_is_not_offered(): void
    {
        [$owner] = $this->agentsInChats();
        [, $child] = $this->assignedFamily();
        $record = $this->documentOf($owner);

        $this->dispatch(new ShareRecordCommand($record, Audience::ofActor($child->actorId)));

        $content = $this->assertDialog(
            self::PAGE,
            DialogReferenceData::forRecord(ShareRecordDialog::class, $record),
            fn (AssertableInertia $page) => $page->where('dialog.takesSeveral', true),
        );

        $choices = array_merge(...array_column($content['groups'], 'choices'));
        $chosen = array_filter($choices, static fn (array $choice): bool => $choice['isChosen']);

        $this->assertSame([$child->name], array_values(array_column($chosen, 'label')));
    }

    public function test_sharing_with_only_the_chosen_ones_ends_the_others(): void
    {
        [$owner, $first] = $this->agentsInChats();
        $second = $this->agentOn($this->codexAccount('More'));
        $record = $this->documentOf($owner);

        $this->dispatch(new ShareRecordCommand($record, Audience::ofActor($first->actorId)));

        $this->runFromPage(ShareRecordWithOnlyCommand::class, ['record' => $record], [
            'audiences' => ["actor:{$second->actorId}"],
        ]);

        $this->assertSame([$second->actorId], $this->sharedWith($record));

        $this->runFromPage(ShareRecordWithOnlyCommand::class, ['record' => $record], ['audiences' => []]);
        $this->assertSame([], $this->sharedWith($record));
    }

    public function test_hand_over_names_each_agent_by_its_chat_and_keeps_it_shared_when_wanted(): void
    {
        [$owner, $other] = $this->agentsInChats();
        $record = $this->documentOf($owner);

        $content = $this->assertDialog(
            self::PAGE,
            DialogReferenceData::forRecord(HandOverRecordDialog::class, $record),
            fn (AssertableInertia $page) => $page
                ->where('dialog.groups.0.choices.0.label', 'Delivery days')
                ->where('dialog.groups.0.choices.0.detail', $other->name)
                ->where('dialog.keepLabel', __('core.receivers.hand_over.keep', ['name' => $owner->name])),
        );

        $this->post($content['action'], [
            'receiver' => $other->actorId,
            'staysShared' => true,
        ])->assertRedirect();

        $this->assertSame($other->actorId, $this->ownerOf($record));
        $this->assertSame([$owner->actorId], $this->sharedWith($record));
    }

    public function test_every_document_a_deleted_agent_left_goes_to_the_one_chosen(): void
    {
        [$gone, $other] = $this->agentsInChats();
        $records = [$this->documentOf($gone), $this->documentOf($gone)];

        $this->dispatch(new DeleteAgentCommand($gone->id, DeleteAgentData::new()));

        $content = $this->assertDialog(
            self::PAGE,
            DialogReferenceData::forRecord(HandOverRecordsOfDialog::class, "document:{$gone->actorId}"),
            fn (AssertableInertia $page) => $page->where('dialog.title', trans_choice('core.receivers.hand_over.title_all', 2)),
        );

        $this->post($content['action'], ['receiver' => $other->actorId])->assertRedirect();

        $this->assertSame([$other->actorId, $other->actorId], array_map($this->ownerOf(...), $records));
    }

    public function test_what_a_user_has_is_not_handed_over_at_once(): void
    {
        [, $other] = $this->agentsInChats();
        $user = $this->actor();
        $record = $this->documentOf($user);

        $address = ReaderActionAddress::withoutRecord(HandOverRecordsOfCommand::class, [
            'type' => 'document',
            'owner' => $user->actorId(),
        ]);

        $this->withExceptionHandling()->post($address, ['receiver' => $other->actorId])->assertNotFound();

        $this->assertSame($user->actorId(), $this->ownerOf($record));
    }

    public function test_a_record_that_is_not_there_opens_no_dialog_and_goes_to_nobody(): void
    {
        [, $other] = $this->agentsInChats();
        $missing = 'document:01kaaaaaaaaaaaaaaaaaaaaaaa';
        $address = ReaderActionAddress::withoutRecord(HandOverRecordCommand::class, ['record' => $missing]);

        $this->assertDialogNotFound(self::PAGE, DialogReferenceData::forRecord(ShareRecordDialog::class, $missing));

        $this->withExceptionHandling()->post($address, ['receiver' => $other->actorId])->assertNotFound();
    }

    /**
     * Two agents, each in a chat of its own with the user.
     *
     * @return array{AgentResource, AgentResource}
     */
    private function agentsInChats(): array
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $agents = [$this->agentOn($accountId), $this->agentOn($accountId)];

        foreach (['Spring stock', 'Delivery days'] as $position => $label) {
            $this->domain(InboxesApi::class)->createFor($user, $label, [$user, $agents[$position]]);
        }

        return $agents;
    }

    /**
     * The reference of a document the actor made.
     */
    private function documentOf(Actor $actor): string
    {
        $data = CreateDocumentData::new(title: 'Stock list', abstract: 'What is there.', body: '# Stock');
        $document = $this->asActor($actor, fn (): object => $this->dispatch(new CreateDocumentCommand($data)));

        return "document:{$document->id}";
    }

    /**
     * Runs the command as a page does.
     *
     * @param  class-string  $command
     * @param  array<string, string>  $named  what its address names
     * @param  array<string, mixed>  $values
     * @return void
     */
    private function runFromPage(string $command, array $named, array $values): void
    {
        $this->post(ReaderActionAddress::withoutRecord($command, $named), $values)->assertRedirect();
    }

    /**
     * The actors the record is shared with.
     *
     * @return list<string>
     */
    private function sharedWith(string $record): array
    {
        return RecordShare::query()->ofRecord(RecordReference::fromText($record))->get()
            ->map(static fn (RecordShare $share): string => $share->audience()->id)
            ->values()
            ->all();
    }

    /**
     * Who has the record.
     */
    private function ownerOf(string $record): string
    {
        return $this->app->make(RecordOwnerFilter::class)->ownerIdOf(RecordReference::fromText($record))->get();
    }
}
