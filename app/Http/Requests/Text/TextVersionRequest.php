<?php

declare(strict_types=1);

namespace App\Http\Requests\Text;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\RecordTargetRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * Which version of a record's text to describe: the one named, or the current one.
 *
 * @deprecated
 */
#[Scoped]
final class TextVersionRequest extends RecordTargetRequest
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
                'nullable',
                'string',
                'max:64',
            ],
        ];
    }

    public function version(): string|null
    {
        return $this->optionalString('version');
    }
}
