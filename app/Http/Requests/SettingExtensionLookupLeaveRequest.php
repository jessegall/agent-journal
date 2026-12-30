<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A request that says the page of a look at a link was left.
 */
#[Scoped]
final class SettingExtensionLookupLeaveRequest extends SettingRequest
{
    /**
     * The id the page gave the look.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['asked' => ['required', 'string', 'max:64', 'alpha_dash']];
    }

    /**
     * The id of the look the page left.
     */
    public function asked(): string
    {
        return $this->string('asked')->value();
    }
}
