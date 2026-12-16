<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Http\Resolvers\GithubRepositoriesResolver;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The reload of the repository picker: the words it searches for.
 */
final class GithubRepositoriesRequest extends FormRequest
{
    /**
     * The words searched for; empty for every repository.
     */
    public function words(): string
    {
        return $this->string(GithubRepositoriesResolver::WORDS)->toString();
    }

    /**
     * The reload holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
