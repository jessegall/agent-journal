<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReloadSignals;

use App\Engine\Records\Attributes\ReloadSignal;

/**
 * An extension that answers for the record it is given, and a record that names its signals with the attribute.
 */
#[ReloadSignal(LampEvent::class)]
final class LampExtension
{
    /**
     * The groups that change what the extension adds to the record's reader; none for another record.
     */
    public function invalidatedBy(string $record): array
    {
        return [
            LampEvent::class,
        ];
    }
}
