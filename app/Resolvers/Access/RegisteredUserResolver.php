<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Dtos\Support\EmailSelection;
use App\Access\Models\User;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

/**
 * The user registered with this email address; a missing one fails the read.
 *
 * @extends AbstractResolver<User>
 */
final class RegisteredUserResolver extends AbstractResolver
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(UserResolver::WITH_EMAIL, 'email')]
        private readonly UserResolver $user,

    ) {}

    /**
     * The resolver of the user with this email address.
     */
    public static function withEmail(string $email): self
    {
        $selection = new EmailSelection($email);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): User
    {
        return $this->user->resolve();
    }
}
