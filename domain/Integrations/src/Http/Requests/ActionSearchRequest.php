<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The words the actions of a service are searched for.
 */
#[Scoped]
final class ActionSearchRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The words searched for; none for every action.
     *
     * @return Option<string>
     */
    public function words(): Option
    {
        return $this->optionalString('words');
    }

    /**
     * The search holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
