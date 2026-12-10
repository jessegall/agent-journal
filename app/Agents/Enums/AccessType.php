<?php

declare(strict_types=1);

namespace App\Agents\Enums;

use App\Access\Enums\ProfileAudience;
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

    /**
     * Whether this access changes files or runs what changes them, which a read-only subagent's workspace never allows.
     */
    public function changesFiles(): bool
    {
        return in_array($this, [self::Create, self::Edit, self::Delete, self::Test, self::Build], true);
    }

    /**
     * Which built-in agent profiles this access is for on an ordinary policy: journal work for anyone, running tests
     * and builds for a profile that may change its workspace, deleting for a coordinator, and administration for
     * the owner.
     */
    public function audience(): ProfileAudience
    {
        return match ($this) {
            self::Read, self::Search, self::Create, self::Edit,
            self::Execute, self::Network, self::Publish => ProfileAudience::Anyone,
            self::Test, self::Build => ProfileAudience::Writable,
            self::Delete => ProfileAudience::Main,
            self::Admin => ProfileAudience::Owner,
        };
    }
}
