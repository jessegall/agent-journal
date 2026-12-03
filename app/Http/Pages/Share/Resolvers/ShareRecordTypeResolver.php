<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;

/**
 * The type of the record the share shares.
 *
 * @extends Resolver<string>
 */
final class ShareRecordTypeResolver extends Resolver
{
    public function __construct(private readonly ShareResolver $share) {}

    public function resolve(): string
    {
        return $this->share->resolve()->root_type;
    }
}
