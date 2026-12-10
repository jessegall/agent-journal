<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Enums\IntegrationProvider;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class IntegrationsRequest extends FormRequest
{
    /**
     * The query value that names the page of repositories read.
     */
    public const string PAGE = 'page';

    public function provider(): IntegrationProvider|null
    {
        $selected = $this->route('integration');

        if (! $this->isSelectedText($selected)) {
            return null;
        }

        return IntegrationProvider::tryFrom($selected);
    }

    public function pageNumber(): int
    {
        return max(1, $this->integer(self::PAGE, 1));
    }

    public function searchWords(): string
    {
        return trim($this->string('q')->toString());
    }

    /** @phpstan-assert-if-true string $selected */
    private function isSelectedText(mixed $selected): bool
    {
        return is_string($selected);
    }
}
