<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * The request of the page that opens a container's log beside the Services section: the container its address names,
 * and whether it is one of the agent daemon's.
 */
final class ServiceLogRequest extends FormRequest
{
    /**
     * The name of the route value that holds the container.
     */
    public const string CONTAINER = 'container';

    /**
     * The name of the switch that says the container is one of the agent daemon's.
     */
    public const string AGENT = 'agent';

    /**
     * The container the address names.
     */
    public function container(): string
    {
        return (string) $this->route(self::CONTAINER);
    }

    /**
     * Whether the container is one of the agent daemon's.
     */
    public function isAgentContainer(): bool
    {
        return $this->boolean(self::AGENT);
    }

    /**
     * The values of the address of the container's log.
     *
     * @return array<string, string>
     */
    public function addressValues(): array
    {
        if ($this->isAgentContainer()) {
            return [
                self::CONTAINER => $this->container(),
                self::AGENT => '1',
            ];
        }

        return [
            self::CONTAINER => $this->container(),
        ];
    }

    /**
     * A container name is plain letters, digits, dots, dashes and underscores.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::CONTAINER => [
                'required',
                'string',
                'max:128',
                'regex:/^[A-Za-z0-9_.-]+$/',
            ],
        ];
    }

    /**
     * Checks the container the address names as the request's own value.
     */
    #[Override]
    protected function prepareForValidation(): void
    {
        $this->merge([self::CONTAINER => $this->container()]);
    }
}
