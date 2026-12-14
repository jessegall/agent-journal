<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordTypeNames;

/**
 * The owner of the record type shelf.
 */
final class ShelvesDomain
{
    /**
     * @return array<string, class-string>
     */
    public function recordTypes(): array
    {
        return [
            'shelf' => Shelf::class,
        ];
    }
}
