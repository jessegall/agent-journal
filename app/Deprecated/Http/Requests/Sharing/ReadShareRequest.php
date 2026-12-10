<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * One public share request: the token and the path after it from the route, and where a page of children goes on.
 *
 * @deprecated
 */
#[Scoped]
final class ReadShareRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'cursor' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function token(): string
    {
        return (string) $this->route('token');
    }

    public function sharePath(): string
    {
        return (string) $this->route('path', '');
    }

    public function cursor(): string|null
    {
        return $this->optionalString('cursor');
    }

    public function wantsHeadOnly(): bool
    {
        return $this->isMethod('HEAD');
    }
}
