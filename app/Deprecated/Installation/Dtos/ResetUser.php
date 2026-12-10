<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Dtos;

use App\Deprecated\Access\Models\User;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * The signed-in user a factory reset keeps, as the values the reset file needs to restore them.
 *
 * @deprecated
 */
final class ResetUser extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $passwordHash,
        public readonly CarbonImmutable|null $verifiedAt = null,
    ) {}

    public static function of(User $user): self
    {
        return new self($user->id, $user->name, $user->email, $user->getAuthPassword(), $user->email_verified_at);
    }
}
