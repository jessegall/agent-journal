<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Support;

use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Resources\DraftResource;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;

trait SeedsDrafts
{
    use SeedsAccounts;

    /**
     * A draft of a form with a title and a brief that waits in the chat of the signed-in actor's drafter.
     */
    private function waitingDraft(): DraftResource
    {
        Queue::fake([ReplyToMessage::class]);

        if (Account::query()->held()->doesntExist()) {
            $this->codexAccount('Drafter');
        }

        $data = CreateDraftData::new('tasks.create', [
            [
                'name' => 'title',
                'label' => 'Title',
            ],
            [
                'name' => 'brief',
                'label' => 'Brief',
            ],
        ], 'Fix the login page by Friday');

        return $this->dispatch(new CreateDraftCommand($data));
    }

    /**
     * A draft that waits in the chat of another actor's drafter.
     */
    private function draftOfAnother(): DraftResource
    {
        return $this->asActor($this->newActor(), $this->waitingDraft(...));
    }
}
