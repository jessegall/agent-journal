<?php

declare(strict_types=1);

namespace App\Http\Requests\Setup;

use App\Http\Requests\SetupProgressRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The visit that ends the setup the address names.
 */
#[Scoped]
final class CompleteSetupRequest extends SetupProgressRequest
{
    /**
     * The key of the setup the address names.
     */
    public function setupKey(): string
    {
        return (string) $this->route('setup');
    }

    /**
     * The address holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
