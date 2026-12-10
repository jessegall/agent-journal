<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * What a shell line or a host operation does, as its classification says: the accesses a profile's host scopes
 * permit and a script command's effects name. It decides nothing about records; that is AccessType's.
 *
 * @deprecated
 */
enum ShellAccess: string
{
    case Read = 'read';
    case Search = 'search';
    case Create = 'create';
    case Edit = 'edit';
    case Delete = 'delete';
    case Execute = 'execute';
    case Test = 'test';
    case Build = 'build';
    case Network = 'network';
    case Publish = 'publish';
    case Admin = 'admin';

    /**
     * Whether this access changes files or runs what changes them, which a read-only subagent's workspace never allows.
     */
    public function changesFiles(): bool
    {
        return in_array($this, [self::Create, self::Edit, self::Delete, self::Test, self::Build], true);
    }
}
