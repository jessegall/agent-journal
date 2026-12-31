<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Documents;
use Domain\Documents\DocumentFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The documents as other domains look them up: the published ones and the drafts of the actor who looks.
 *
 * @extends ResourceApi<DocumentContract, DocumentFilters>
 */
#[Scoped]
#[Bind(Documents\DocumentsApi::class)]
interface DocumentsApi extends ResourceApi {}
