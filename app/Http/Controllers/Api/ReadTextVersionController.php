<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Text\ReadTextVersionPayload;
use App\Http\Pages\Data\TextVersionSummary;
use App\Records\Contracts\RecordLookup;
use App\Support\Reads\Contracts\TextLookup;
use App\Support\RecordReference;

/**
 * Answers a record's text version.
 */
final readonly class ReadTextVersionController
{
    public function __invoke(
        ReadTextVersionPayload $call,
        TextLookup $text,
        RecordLookup $records,
    ): TextVersionSummary {
        return $text->version($records->identify(RecordReference::parse($call->target)), $call->version);
    }
}
