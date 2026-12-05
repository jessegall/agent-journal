<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\Web\TargetFormRequest;

/**
 * A page about one document: its address names the document's number.
 */
final class DocumentPageRequest extends TargetFormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    protected function targetParameter(): string
    {
        return 'document';
    }
}
