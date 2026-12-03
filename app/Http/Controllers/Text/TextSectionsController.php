<?php

declare(strict_types=1);

namespace App\Http\Controllers\Text;

use App\Http\Requests\Text\TextSectionsRequest;
use App\Records\Contracts\RecordRepository;
use App\Records\Reads\Contracts\TextRepository;
use Illuminate\Http\JsonResponse;

/**
 * A page of the sections of one version of a record's text.
 */
final readonly class TextSectionsController
{
    public function __invoke(TextSectionsRequest $request, TextRepository $text, RecordRepository $records): JsonResponse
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
