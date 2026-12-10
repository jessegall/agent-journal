<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Shell\Concerns\ShellReceiptResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ShellReceiptResolverScopes;
use App\Shell\Models\ShellReceipt;
use App\Support\Resolver\ModelResolver;

/**
 * The ShellReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellReceipt>
 */
class ShellReceiptResolver extends ModelResolver
{
    use ShellReceiptResolverIdeSupport;
    use ShellReceiptResolverScopes;
}
