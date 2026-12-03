<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Enums\IntegrationProvider;
use Illuminate\Foundation\Http\FormRequest;

final class IntegrationsRequest extends FormRequest
{
    public function provider(): IntegrationProvider|null
    {
        $chosen = $this->route('integration');

        if (! is_string($chosen)) {
            return null;
        }

        return IntegrationProvider::tryFrom($chosen);
    }

    public function pageNumber(): int
    {
        return max(1, $this->integer('page', 1));
    }

    public function searchWords(): string
    {
        return trim($this->string('q')->toString());
    }
}
