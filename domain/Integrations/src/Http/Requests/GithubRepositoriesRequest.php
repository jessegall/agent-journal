<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use Domain\Integrations\Http\Resolvers\GithubRepositoriesResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The reload of the repository picker: the words it searches for.
 */
#[Scoped]
final class GithubRepositoriesRequest extends FormRequest
{
    /**
     * The words searched for; none for every repository.
     *
     * @return Option<string>
     */
    public function words(): Option
    {
        $words = $this->string(GithubRepositoriesResolver::WORDS)->trim()->toString();

        return Option::fromValue($words);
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
