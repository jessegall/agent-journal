<?php

declare(strict_types=1);

namespace App\Http\Controllers\Text;

use App\Http\Requests\Text\ReadTextRequest;
use App\Http\Resolvers\Text\RecordTextSource;
use App\Records\Contracts\RecordRegistry;
use Illuminate\Http\JsonResponse;

/**
 * A bounded part of one version of a record's text.
 *
 * @deprecated
 */
final readonly class ReadTextController
{
    public function __invoke(ReadTextRequest $request, RecordTextSource $text, RecordRegistry $records): JsonResponse
    {
        $read = $request->toData();

        return new JsonResponse($text->read($read->record($records), $read->version, $read->selection()));
    }
}
