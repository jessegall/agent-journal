<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * What a tunnel is opened with, as an owner of the journal typed it: its server, its key, or the key they saved as a
 * secret.
 */
#[Scoped]
final class JournalTunnelUpdateRequest extends JournalTunnelRequest
{
    use ParsesOptionalInput;

    /**
     * What the fields may hold; the command checks the server and the key themselves.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'server' => ['nullable', 'string'],
            'key' => ['nullable', 'string'],
            'secret' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * The server the user named.
     *
     * @return Option<string>
     */
    public function serverName(): Option
    {
        return $this->optionalString('server');
    }

    /**
     * The key the user typed.
     *
     * @return Option<string>
     */
    public function typedKey(): Option
    {
        return $this->optionalString('key');
    }

    /**
     * What stands for the saved key the user chose.
     *
     * @return Option<string>
     */
    public function savedKeyToken(): Option
    {
        return $this->optionalString('secret');
    }
}
