<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

/**
 * A handler whose user is read by the email its command names.
 */
final readonly class EmailUserReader
{
    /**
     * @param  UserResolver<Option<User>>  $user
     */
    public function __construct(
        #[Optional, Scoped(UserResolver::WITH_EMAIL)]
        private UserResolver $user,
    ) {}

    public function handle(UserPick $command): void {}
}
