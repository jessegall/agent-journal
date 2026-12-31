<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The read of the dialog that makes automations from examples, with the chat chosen in it.
 */
#[Scoped]
final class UseExampleRequest extends FormRequest
{
    /**
     * The chosen chat; none until one is chosen.
     *
     * @return Option<string>
     */
    public function chosenPlace(): Option
    {
        return Option::fromValue($this->string('place')->toString());
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['place' => ['sometimes', 'string']];
    }
}
