<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The visit of the page that reads a list of plugins, with the address of the list.
 */
#[Scoped]
final class PluginListRequest extends PluginRequest
{
    use ParsesOptionalInput;

    /**
     * The address is checked where the list is read, which says in the page what is wrong with it.
     *
     * @return array<string, mixed>
     */
    #[Override]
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
        return $this->optionalString('address');
    }
}
