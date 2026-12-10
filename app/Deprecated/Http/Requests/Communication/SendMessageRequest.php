<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Communication;

use App\Deprecated\Http\Requests\Concerns\ParsesOptionalInput;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class SendMessageRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'inboxId' => [
                'required',
                'string',
                'size:26',
            ],
            'body' => [
                'required',
                'string',
            ],
            'targetMessageNumber' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }

    public function command(): SendMessageCommand
    {
        return new SendMessageCommand(
            $this->string('inboxId')->toString(),
            $this->string('body')->toString(),
            $this->optionalInteger('targetMessageNumber'),
        );
    }
}
