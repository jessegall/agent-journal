<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Text;

use App\Deprecated\Http\Resolvers\Text\TextVersionResolver;
use Illuminate\Http\JsonResponse;

/**
 * The version of a record's text: its id, label and line count.
 *
 * @deprecated
 */
final readonly class TextVersionController
{
    public function __invoke(TextVersionResolver $version): JsonResponse
    {
        return new JsonResponse($version->resolve());
    }
}
