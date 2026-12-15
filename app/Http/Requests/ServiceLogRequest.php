<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The reload that opens a container's log on the Services page: the container, and whether it is one of the agent
 * daemon's.
 */
final class ServiceLogRequest extends FormRequest
{
    /**
     * The name of the container in the reload.
     */
    public const string CONTAINER = 'container';

    /**
     * The name of the switch that says the container is one of the agent daemon's.
     */
    public const string AGENT = 'agent';

    /**
     * The container the reload names.
     */
    public function container(): string
    {
        return $this->string(self::CONTAINER)->toString();
    }

    /**
     * Whether the container is one of the agent daemon's.
     */
    public function isAgentContainer(): bool
    {
        return $this->boolean(self::AGENT);
    }

    /**
     * A container name is plain letters, digits, dots, dashes and underscores.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::CONTAINER => ['required', 'string', 'max:128', 'regex:/^[A-Za-z0-9_.-]+$/'],
        ];
    }
}
