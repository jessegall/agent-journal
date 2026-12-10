<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Text;

use App\Deprecated\Http\Resolvers\Text\TextSectionsResolver;
use Illuminate\Http\JsonResponse;

/**
 * A page of the sections of one version of a record's text.
 *
 * @deprecated
 */
final readonly class TextSectionsController
{
    public function __invoke(TextSectionsResolver $sections): JsonResponse
    {
        return new JsonResponse($sections->resolve());
    }
}
