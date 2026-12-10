<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Attributes;

use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\KeyQueryResolver;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use Attribute;
use Illuminate\Contracts\Container\ContextualAttribute;

/**
 * Says what a resolver parameter resolves as: an option, a collection or a page. Without it the parameter resolves
 * as one record. #[Optional], #[Many] and #[Paged] are the short forms of the option, the collection and the page.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
readonly class Resolve implements ContextualAttribute
{
    public const string ONE = OneResolver::class;

    public const string OPTIONAL = OptionResolver::class;

    public const string COLLECTION = CollectionResolver::class;

    public const string PAGINATOR = PaginatorResolver::class;

    public const string KEY_QUERY = KeyQueryResolver::class;

    /**
     * @param  class-string<ModelResolverDelegate<mixed>>  $delegate
     */
    public function __construct(public string $delegate = self::ONE) {}
}
