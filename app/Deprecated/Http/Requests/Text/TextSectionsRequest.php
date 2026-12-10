<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Text;

use App\Deprecated\Http\Requests\Concerns\ParsesOptionalInput;
use App\Deprecated\Http\Requests\RecordTargetRequest;
use App\Deprecated\Support\Reads\Dtos\PageSize;
use Illuminate\Container\Attributes\Scoped;

/**
 * A page of the sections of one version of a record's text, after a section number.
 *
 * @deprecated
 */
#[Scoped]
final class TextSectionsRequest extends RecordTargetRequest
{
    use ParsesOptionalInput;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'target' => $this->targetRules(),
            'version' => [
                'required',
                'string',
                'max:64',
            ],
            'after_section' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }

    public function version(): string
    {
        return $this->string('version')->toString();
    }

    public function afterSection(): int
    {
        return $this->integer('after_section');
    }

    public function pageSize(): PageSize
    {
        return PageSize::of($this->optionalInteger('per_page'));
    }
}
