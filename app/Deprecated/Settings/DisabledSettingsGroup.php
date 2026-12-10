<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

/**
 * A group that can be switched off, read while it was off: it names the group and the revision, and gives no values.
 *
 * @deprecated
 */
final readonly class DisabledSettingsGroup
{
    public function __construct(public string $owner, public string $key, public int $revision) {}
}
