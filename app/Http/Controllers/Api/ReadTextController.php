<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Text\ReadTextPayload;
use App\Records\Contracts\RecordLookup;
use App\Records\Reads\Contracts\TextLookup;
use App\Support\RecordReference;
use App\Support\TextPart;

/**
 * Answers the lines or section of a text version asked for.
 */
final readonly class ReadTextController
{
    public function __invoke(ReadTextPayload $call, TextLookup $text, RecordLookup $records): TextPart
    {
        $target = $records->identify(RecordReference::parse($call->target));

        return $text->read($target, $call->version, $call->selection());
    }
}
