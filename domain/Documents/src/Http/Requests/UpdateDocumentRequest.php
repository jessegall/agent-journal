<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\DocumentsStore;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Models\Document;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * The request that changes a document: its title, abstract and text, or its status.
 */
final class UpdateDocumentRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        $status = Rule::enum(DocumentStatus::class);

        return [
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'abstract' => ['sometimes', 'required', 'string', 'max:400'],
            'body' => ['sometimes', 'required', 'string'],
            'status' => ['sometimes', $status],
        ];
    }

    /**
     * The change the request asks for, holding only the fields it sends.
     */
    public function update(): UpdateDocumentData
    {
        return UpdateDocumentData::from($this->validated());
    }

    /**
     * The document the address names; not found when it does not exist.
     */
    public function record(): Document
    {
        return $this->store(DocumentsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the document's id.
     */
    protected function routeParameter(): string
    {
        return 'document';
    }
}
