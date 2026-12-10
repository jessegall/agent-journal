<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\HasUlidKey;
use Carbon\CarbonImmutable;
use Laravel\Passkeys\Passkey as PackagePasskey;

/**
 * @property string $id
 * @property string $user_id
 * @property string $name
 * @property string $credential_id
 * @property array<array-key, mixed> $credential
 * @property CarbonImmutable|null $last_used_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string|null $authenticator
 * @property-read User $user
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class Passkey extends PackagePasskey implements Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use Linkable;
}
