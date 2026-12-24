<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Domain\JournalLinks\Data\JoinJournalData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The link of an invite pasted to join the journal it is from. What was pasted is checked by the values.
 */
#[Scoped]
final class JournalLinkStoreRequest extends FormRequest
{
    /**
     * That a link was pasted; the command checks the link itself.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['link' => ['required', 'string']];
    }

    /**
     * What the other journal is joined with.
     */
    public function joining(): JoinJournalData
    {
        return JoinJournalData::new($this->string('link')->toString());
    }
}
