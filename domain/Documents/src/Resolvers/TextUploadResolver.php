<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\Concerns\TextUploadResolverIdeSupport;
use Domain\Documents\Resolvers\Scopes\TextUploadResolverScopes;

/**
 * The TextUpload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TextUpload>
 */
class TextUploadResolver extends ModelResolver
{
    use TextUploadResolverIdeSupport;
    use TextUploadResolverScopes;
}
