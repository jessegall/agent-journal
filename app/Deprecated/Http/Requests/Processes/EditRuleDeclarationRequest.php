<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Processes;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class EditRuleDeclarationRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'declaration' => [
                'required',
                'string',
                'max:262144',
            ],
            'expected_revision' => [
                'required',
                'integer',
                'min:0',
            ],
            'reason' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function declaration(): string
    {
        return $this->string('declaration')->toString();
    }

    public function expectedRevision(): int
    {
        return $this->integer('expected_revision');
    }

    public function reason(): string
    {
        return $this->string('reason')->toString();
    }
}
