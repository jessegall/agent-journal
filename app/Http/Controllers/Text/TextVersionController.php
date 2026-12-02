<?php

declare(strict_types=1);

namespace App\Http\Controllers\Text;

use App\Http\Requests\Text\TextVersionRequest;
use App\Records\Contracts\RecordLookup;
use App\Records\Reads\Contracts\TextLookup;
use Illuminate\Http\JsonResponse;

/**
 * The version of a record's text: its id, label and line count.
 */
final readonly class TextVersionController
{
    public function __invoke(TextVersionRequest $request, TextLookup $text, RecordLookup $records): JsonResponse
    {
        return new JsonResponse($text->version($request->target($records), $request->version()));
    }
}
