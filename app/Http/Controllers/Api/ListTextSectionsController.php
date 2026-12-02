<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Text\ListTextSectionsPayload;
use App\Http\Pages\Data\TextSections;
use App\Records\Contracts\RecordLookup;
use App\Records\Reads\Contracts\TextLookup;
use App\Support\Reads\Data\PageSize;
use App\Support\RecordReference;

/**
 * Answers a page of a text version's sections.
 */
final readonly class ListTextSectionsController
{
    public function __invoke(ListTextSectionsPayload $call, TextLookup $text, RecordLookup $records): TextSections
    {
        $target = $records->identify(RecordReference::parse($call->target));

        return $text->sections($target, $call->version, $call->afterSection, PageSize::of($call->perPage));
    }
}
