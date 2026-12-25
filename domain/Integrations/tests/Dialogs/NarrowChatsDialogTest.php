<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\Dialogs\NarrowChatsDialog;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(NarrowChatsDialog::class)]
final class NarrowChatsDialogTest extends EngineTestCase
{
    use SeedsChatAccounts;

    public function test_it_lists_the_older_chats_and_narrows_those_that_stay_ticked(): void
    {
        $this->seedAda();

        $older = [$this->chatOf($this->ada), $this->chatOf($this->ada)];

        $this->seedAsCommand(function () use ($older): void {
            $this->account->setInNewChats($this->ada, ChatAccountAccess::All, followingIds: []);
            $this->account->setInNewChats($this->ada, ChatAccountAccess::Chosen, $older);
        });

        $this->actingAs($this->ada);

        $dialog = DialogReferenceData::forRecord(NarrowChatsDialog::class, $this->account->id);
        $page = route('integrations.show', $this->account->id);

        $shown = $this->assertDialog($page, $dialog, static fn (AssertableInertia $page) => $page
            ->has('dialog.narrowForm.chats', 2)
            ->where('dialog.narrowForm.chats.0.id', $older[1])
            ->where('dialog.narrowForm.chats.0.project', null));

        $this->post($shown['narrowForm']['storeHref'], ['inboxIds' => [$older[0]]])->assertRedirect();

        $kept = ChatAccount::query()->forAccount($this->account->id)->unchosen()->sole();

        $this->assertSame($older[1], $kept->inbox_id);
    }
}
