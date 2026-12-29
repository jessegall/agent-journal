<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Fluent;
use Override;

/**
 * Reads a text a form left empty, which Laravel gives as null, as a blank one.
 */
trait ReadsEmptyTexts
{
    /**
     * The texts of a profile that may be blank.
     */
    private const array BLANK_TEXTS = ['brief', 'description', 'toolkitImageId'];

    /**
     * The Data of the values, with each of those texts as the user left it.
     *
     * @param  Arrayable<string, mixed>|array<string, mixed>  $payload
     * @return static
     */
    #[Override]
    public static function validateAndCreate(Arrayable|array $payload): static
    {
        $values = $payload instanceof Arrayable ? $payload->toArray() : $payload;
        $given = new Fluent($values);
        $emptyFields = array_keys($values, null, strict: true);

        foreach (array_intersect(self::BLANK_TEXTS, $emptyFields) as $field) {
            $values[$field] = $given->string($field)->toString();
        }

        return parent::validateAndCreate($values);
    }
}
