<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Processes;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class ImportRuleProposalsRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['declarations' => [
            'required',
            'string',
            'max:262144',
        ]];
    }

    public function declarations(): string
    {
        return $this->string('declarations')->toString();
    }
}
