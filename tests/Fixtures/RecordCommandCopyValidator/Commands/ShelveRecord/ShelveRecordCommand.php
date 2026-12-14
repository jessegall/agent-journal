<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordCommandCopyValidator\Commands\ShelveRecord;

use App\Engine\Bus\Contracts\BusMessage;
use Tests\Fixtures\RecordCommandCopyValidator\Contracts\Shelvable;

final readonly class ShelveRecordCommand implements BusMessage
{
    public function __construct(public string $shelfId, public Shelvable $shelvable) {}
}
