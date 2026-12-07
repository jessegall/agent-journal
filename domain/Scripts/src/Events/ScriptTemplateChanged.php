<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Support\Data\RecordIdentity;

final readonly class ScriptTemplateChanged implements ScriptTemplateEvent
{
    use DefersUntilCommit;

    public function __construct(public RecordIdentity $template) {}
}
