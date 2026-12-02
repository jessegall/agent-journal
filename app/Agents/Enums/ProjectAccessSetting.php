<?php

declare(strict_types=1);

namespace App\Agents\Enums;

use App\Agents\Models\AgentProjectGrant;

/**
 * What the owner sets an agent's access to one project to: off, read only or writable. Off is no grant at all.
 */
enum ProjectAccessSetting: string
{
    case Off = 'off';
    case ReadOnly = 'read_only';
    case Writable = 'writable';

    public static function ofGrant(AgentProjectGrant|null $grant): self
    {
        if ($grant === null) {
            return self::Off;
        }

        return self::ofAccess($grant->access);
    }

    public static function ofAccess(ProjectAccess $access): self
    {
        return self::from($access->value);
    }

    /**
     * The grant's access this setting stands for; off has none.
     */
    public function grantedAccess(): ProjectAccess
    {
        return ProjectAccess::from($this->value);
    }

    /**
     * How the setting reads in a sentence, such as "B becomes read only".
     */
    public function phrase(): string
    {
        return match ($this) {
            self::Off => 'off',
            self::ReadOnly => 'read only',
            self::Writable => 'writable',
        };
    }

    public function isOff(): bool
    {
        return $this === self::Off;
    }

    /**
     * Whether this setting reaches less far than the other: off below read only below writable.
     */
    public function isBelow(self $other): bool
    {
        return $this->reach() < $other->reach();
    }

    private function reach(): int
    {
        return match ($this) {
            self::Off => 0,
            self::ReadOnly => 1,
            self::Writable => 2,
        };
    }
}
