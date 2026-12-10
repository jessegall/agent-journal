<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Access;

use App\Deprecated\Access\Dtos\Support\EmailSelection;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The user with an email address; none when no user has it.
 *
 * @extends AbstractResolver<Option<User>>
 */
final class UserByEmailResolver extends AbstractResolver
{
    /**
     * @param  UserResolver<Option<User>>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly UserResolver $user,

        // ----------[ Dependencies ]----------

        private readonly EmailSelection $page,

    ) {}

    /**
     * The resolver of the user with the email address.
     */
    public static function withEmail(string $email): self
    {
        $selection = new EmailSelection($email);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<User>
     */
    protected function resolveValue(): Option
    {
        return $this->user->withEmail($this->page->email)->resolve();
    }
}
