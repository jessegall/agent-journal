<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Declarations;

use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\SidebarGroup;

/**
 * A checked sidebar group of an installed domain: its full key and the label its owner gives it.
 *
 * @deprecated
 */
final readonly class RegisteredSidebarGroup
{
    private function __construct(public DomainClient $owner, public string $key, public string $label) {}

    public static function of(DomainClient $owner, SidebarGroup $group): self
    {
        return new self($owner, $owner->fullKey('sidebar group', $group->key), $group->label);
    }
}
