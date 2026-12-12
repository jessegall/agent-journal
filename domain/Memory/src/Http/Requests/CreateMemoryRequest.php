<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Requests;

use Domain\Memory\Data\CreateMemoryData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new memory as the page's creation form sends it.
 */
final class CreateMemoryRequest extends FormRequest
{
    /**
     * The weight a memory made on the page starts with.
     */
    private const int NEW_MEMORY_WEIGHT = 5;

    /**
     * Every field of the form is filled in.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'text' => [
                'required',
                'string',
                'max:400',
            ],
        ];
    }

    /**
     * The memory the form describes.
     */
    public function memory(): CreateMemoryData
    {
        return CreateMemoryData::from([...$this->validated(), 'weight' => self::NEW_MEMORY_WEIGHT]);
    }
}
