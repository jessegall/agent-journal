<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Resources\DraftResource;
use Domain\Core\Inboxes\Contracts\Inboxes;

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

        return $this->dispatch(new CreateDraftCommand($data, new Some($chatId)));
    }

    /**
     * The id of a new chat of the actor with nobody else in it.
     */
    private function chatIdOf(Actor $actor): string
    {
        return $this->domain(Inboxes::class)->create(label: 'Drafter', members: [$actor])->id;
    }
}
