<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Domain\JournalLinks\Data\CreateJournalInviteData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The name typed for the chat an invite opens. What was typed is checked by the values of the command.
 */
#[Scoped]
final class JournalInviteStoreRequest extends FormRequest
{
    /**
     * That the chat has a name.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['label' => ['required', 'string']];
    }

    /**
     * What the invite is made with.
     */
    public function invite(): CreateJournalInviteData
    {
        return CreateJournalInviteData::new($this->string('label')->toString());
    }
}
