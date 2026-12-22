<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The visit of the page that reads a list of plugins, with the address of the list.
 */
final class PluginListRequest extends FormRequest
{
    /**
     * The address is checked where the list is read, which says in the page what is wrong with it.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The address of the list; none until one is given.
     *
     * @return Option<string>
     */
    public function address(): Option
    {
        return Option::fromValue($this->string('address')->trim()->toString())
            ->filter(static fn (string $address): bool => $address !== '');
    }
}
