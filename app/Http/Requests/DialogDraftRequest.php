<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Layouts\Resolvers\DialogDraftResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The address of a page that opens a dialog with a draft: the draft it names.
 */
#[Scoped]
final class DialogDraftRequest extends FormRequest
{
    /**
     * The id of the draft the address names; empty for none.
     */
    public function draftId(): string
    {
        return $this->string(DialogDraftResolver::DRAFT)->toString();
    }

    /**
     * The address holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
