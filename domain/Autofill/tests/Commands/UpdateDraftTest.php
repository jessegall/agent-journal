<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Commands\UpdateDraft\UpdateDraftCommand;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Data\DraftValueData;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Events\DraftUpdated;
use Domain\Autofill\Models\Draft;
use Domain\Autofill\Resources\DraftResource;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use PhpOption\None;
use PhpOption\Some;

#[Tests(UpdateDraftCommand::class)]
final class UpdateDraftTest extends EngineTestCase
{
    private const string TITLE = 'Fix the login page';

    public function test_the_drafter_s_reply_fills_the_draft(): void
    {
        $draft = $this->draft();
        $value = DraftValueData::from(['name' => 'title', 'value' => self::TITLE]);

        $updated = $this->dispatch(new UpdateDraftCommand($draft->id, UpdateDraftData::filled([$value])));

        $this->assertSame(DialogDraftStatus::Filled, $updated->status);
        $this->assertSame(['title' => self::TITLE], Draft::query()->findOrFail($draft->id)->asDialogDraft()->values);
        $this->assertRaised(DraftUpdated::class);
    }

    public function test_a_reply_without_values_refuses_the_draft(): void
    {
        $draft = $this->draft();

        $updated = $this->dispatch(new UpdateDraftCommand($draft->id, UpdateDraftData::refused(self::TITLE)));

        $this->assertSame(DialogDraftStatus::Refused, $updated->status);
        $this->assertSame(self::TITLE, $updated->refusal->get());
    }

    private function draft(): DraftResource
    {
        $actor = $this->actor();
        $chatId = $this->chatId($actor);
        $this->recordEvents();

        return $this->dispatch(new CreateDraftCommand($actor->getKey(), CreateDraftData::from([
            'dialog' => 'tasks.create',
            'fields' => [['name' => 'title', 'label' => 'Title']],
            'sentence' => 'Fix the login page by Friday',
        ]), new Some($chatId), None::create()));
    }

    private function chatId(Actor $actor): string
    {
        $data = CreateInboxData::from(['label' => 'Drafter']);

        return $this->domain(InboxesStore::class)->create($data, [$actor])->id;
    }
}
