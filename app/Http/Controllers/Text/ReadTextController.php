<?php

declare(strict_types=1);

namespace App\Http\Controllers\Text;

use App\Http\Requests\Text\ReadTextRequest;
use App\Records\Contracts\RecordRepository;
use App\Records\Reads\Contracts\TextRepository;
use Illuminate\Http\JsonResponse;

/**
 * A bounded part of one version of a record's text.
 */
final readonly class ReadTextController
{
    public function __invoke(ReadTextRequest $request, TextRepository $text, RecordRepository $records): JsonResponse
    {
        $read = $request->toData();

        return new JsonResponse($text->read($read->record($records), $read->version, $read->selection()));
    }
}
