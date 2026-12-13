<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Resources\DraftResource;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;
use PhpOption\Some;

trait SeedsDrafts
{
    /**
     * A draft of a form with a title and a brief that waits in the chat.
     */
    private function draftIn(string $chatId): DraftResource
    {
        $data = CreateDraftData::from([
            'dialog' => 'tasks.create',
            'fields' => [
                [
                    'name' => 'title',
                    'label' => 'Title',
                ],
                [
                    'name' => 'brief',
                    'label' => 'Brief',
                ],
            ],
            'sentence' => 'Fix the login page by Friday',
        ]);

        return $this->dispatch(new CreateDraftCommand($data, new Some($chatId), None::create()));
    }

    /**
     * The id of a new chat of the actor with nobody else in it.
     */
    private function chatIdOf(Actor $actor): string
    {
        $data = CreateInboxData::from(['label' => 'Drafter']);

        return $this->domain(InboxesApi::class)->create($data, [$actor])->id;
    }
}
