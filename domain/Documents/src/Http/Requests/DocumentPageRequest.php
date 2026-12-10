<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\Web\TargetFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A page about one document: its address names the document's number.
 *
 * @deprecated
 */
#[Scoped]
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
