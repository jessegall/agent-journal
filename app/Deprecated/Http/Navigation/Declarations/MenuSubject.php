<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Declarations;

use App\Deprecated\Http\Navigation\Contracts\MenuRecord;
use App\Deprecated\Support\Resolver\Contracts\Resolver;

/**
 * What a record menu opens on: the record type its target names, the exported subject value its owner hands to every
 * contributed item, and the resolver that reads that subject for the viewer from the target.
 *
 * @deprecated
 */
final readonly class MenuSubject
{
    /**
     * @param  class-string  $subjectClass
     * @param  class-string<Resolver<MenuRecord>>  $resolver
     */
    public function __construct(public string $type, public string $subjectClass, public string $resolver) {}
}
