<?php

declare(strict_types=1);

namespace App\Agents\Enums;

use App\Agents\Exceptions\UnknownAccessType;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * A kind of access an operation needs and a policy grants, always on a resource area; an operation the journal
 * cannot classify has no access type and is never granted.
 */
enum AccessType: string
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
    case ViewAny = 'view_any';
    case View = 'view';
    case Update = 'update';
    case Restore = 'restore';
    case ForceDelete = 'force_delete';

    /**
     * @throws UnknownAccessType
     */
    public static function fromKey(string $key): self
    {
        return self::tryFrom($key) ?? throw UnknownAccessType::forKey($key);
    }

    /**
     * The access whose ability the Gate is asked, or none for an ability of another kind.
     *
     * @return Option<self>
     */
    public static function ofAbility(string $ability): Option
    {
        $value = Str::snake($ability);

        return Option::fromValue(self::tryFrom($value))->filter(fn (self $access): bool => $access->ability() === $ability);
    }

    /**
     * The name Laravel's Gate asks this access by: its policy method.
     */
    public function ability(): string
    {
        return Str::camel($this->value);
    }
}
