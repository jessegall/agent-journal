<?php

declare(strict_types=1);

namespace App\Http\Controllers\Text;

use App\Http\Requests\Text\TextSectionsRequest;
use App\Records\Contracts\RecordLookup;
use App\Records\Reads\Contracts\TextLookup;
use Illuminate\Http\JsonResponse;

/**
 * A page of the sections of one version of a record's text.
 */
final readonly class TextSectionsController
{
    public function __invoke(TextSectionsRequest $request, TextLookup $text, RecordLookup $records): JsonResponse
    {
        $target = $request->target($records);

        $sections = $text->sections(
            $target,
            $request->version(),
            $request->afterSection(),
            $request->pageSize(),
        );

        return new JsonResponse(
            $sections,
        );
    }
}
