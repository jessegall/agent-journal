<?php

declare(strict_types=1);

namespace App\Http\Requests\Processes;

use App\CommandRules\Enums\RequestStatus;
use App\Processes\Enums\RequestSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The command requests page's query: the exact operation searched for, the state, the order and the page.
 */
final class CommandRequestsRequest extends FormRequest
{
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
        $words = trim($this->string('search')->toString());

        if ($words === '') {
            return null;
        }

        return $words;
    }

    public function status(): RequestStatus|null
    {
        return $this->enum('status', RequestStatus::class);
    }

    public function sort(): RequestSort
    {
        return $this->enum('sort', RequestSort::class) ?? RequestSort::Newest;
    }

    public function page(): int
    {
        return $this->integer('page', 1);
    }
}
