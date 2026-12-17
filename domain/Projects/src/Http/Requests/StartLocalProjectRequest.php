<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\Concerns\HasNextAddress;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The start of the command way to connect a project: where the form goes on to, to show the command.
 */
final class StartLocalProjectRequest extends FormRequest
{
    use HasNextAddress;

    /**
     * The name of the value that asks the link to start a chat once it linked the folder.
     */
    public const string STARTS_CHAT = 'startsChat';

    /**
     * The address to go on to is a path of the journal, and whether the link starts a chat is a yes or no.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...self::nextAddressRules(),
            self::STARTS_CHAT => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Whether the link starts a chat in the folder once it linked it.
     */
    public function startsChat(): bool
    {
        return $this->boolean(self::STARTS_CHAT);
    }
}
