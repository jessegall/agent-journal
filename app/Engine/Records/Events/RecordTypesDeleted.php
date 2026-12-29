<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Every record of these types is gone for good, so what names one of them can go too.
 */
final readonly class RecordTypesDeleted implements BusMessage
{
    /**
     * @param  list<string>  $types
     */
    public function __construct(public array $types) {}
}
