<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The address of the Sentry to connect.
 */
#[Scoped]
final class ReadSentryRequest extends IntegrationRequest
{
    /**
     * An https address without anything behind it.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['spec' => ['required', 'string', 'url:https', 'max:500', 'not_regex:/[?#{}]/']];
    }

    /**
     * The address without a slash at its end.
     */
    public function address(): string
    {
        return $this->string('spec')->trim()->rtrim('/')->toString();
    }
}
