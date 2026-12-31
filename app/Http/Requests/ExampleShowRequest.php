<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Examples\ExampleAddress;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A visit of the example of a page, whose address may name one of its records.
 */
#[Scoped]
final class ExampleShowRequest extends FormRequest
{
    /**
     * The key of the record that is open; none for the page alone.
     *
     * @return Option<string>
     */
    public function openedKey(): Option
    {
        return Option::fromValue($this->route(ExampleAddress::OPENED));
    }

    /**
     * The address holds nothing to validate: a key the example does not have opens nothing.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
