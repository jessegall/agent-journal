<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Processes;

use App\Deprecated\Http\Requests\Concerns\ParsesOptionalInput;
use App\Deprecated\Processes\Enums\RequestSort;
use App\Deprecated\Shell\Enums\RequestStatus;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The command requests page's query: the exact operation searched for, the state, the order and the page.
 *
 * @deprecated
 */
#[Scoped]
final class ShellRequestsRequest extends FormRequest
{
    use ParsesOptionalInput;

    public const int LAST_PAGE = 10_000;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:120',
            ],
            'status' => [
                'nullable',
                Rule::enum(RequestStatus::class),
            ],
            'sort' => [
                'nullable',
                Rule::enum(RequestSort::class),
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
                'max:'.self::LAST_PAGE,
            ],
        ];
    }

    public function search(): string|null
    {
        return $this->optionalString('search');
    }

    public function status(): RequestStatus|null
    {
        return $this->enum('status', RequestStatus::class);
    }

    public function sort(): RequestSort
    {
        return $this->enum('sort', RequestSort::class, RequestSort::Newest);
    }

    /** @return array<string, string|null> */
    public function pagerQuery(): array
    {
        return [
            'search' => $this->search(),
            'status' => $this->status()?->value,
            'sort' => $this->sort()->value,
        ];
    }

    public function page(): int
    {
        return $this->integer('page', 1);
    }
}
