<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Delegates\ModelResolverDelegate;
use Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Names what a model resolver parameter resolves as: ModelResolver::ONE for one record, OPTION for a record or none,
 * COLLECTION for every record or PAGINATOR for a page. The container builds that delegate inside the parameter's
 * scopes and hands it to the resolver's delegateTo().
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class ResolvesAs
{
    /**
     * @param  class-string<ModelResolverDelegate<mixed>>  $delegate
     */
    public function __construct(public string $delegate) {}
}
