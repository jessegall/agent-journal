<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use Domain\Toolkits\Data\EntryReferenceData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The toolkits a user put on an image and did not save yet, as the page sends them for a review.
 */
final class ImageDraftRequest extends FormRequest
{
    /**
     * The chosen.
     */
    private const string CHOSEN = 'chosen';

    /**
     * Each toolkit is a key with its version, such as python-toolkit@3.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::CHOSEN => [
                'array',
                'max:200',
            ],
            self::CHOSEN.'.*' => [
                'string',
                'regex:/^[a-z0-9][a-z0-9-]*@[1-9][0-9]*$/',
            ],
        ];
    }

    /**
     * The toolkits from the top down, each once.
     *
     * @return list<EntryReferenceData>
     */
    public function chosen(): array
    {
        $pins = array_unique($this->array(self::CHOSEN));

        return array_values(array_map(EntryReferenceData::ofPin(...), $pins));
    }
}
