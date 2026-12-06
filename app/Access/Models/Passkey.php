<?php

declare(strict_types=1);

namespace App\Access\Models;

use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use App\Support\Eloquent\JournalBuilder;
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
 * @method static JournalBuilder<self> query()
 */
final class Passkey extends PackagePasskey implements Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use Linkable;
}
