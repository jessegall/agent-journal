<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Text;

use App\Deprecated\Http\Requests\Text\ReadTextRequest;
use App\Deprecated\Http\Resolvers\Text\RecordTextSource;
use App\Deprecated\Records\Contracts\RecordRegistry;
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
