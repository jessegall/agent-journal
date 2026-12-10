<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A driver's account is made under its label, signed in by its method.
 */
#[TestsCommand(CreateAccountCommand::class)]
final class CreateAccountTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_account_is_made_under_its_label(): void
    {
        $command = new CreateAccountCommand(DriverKey::fromString('claude'), label: 'Work laptop', method: SignInMethod::Terminal);

        $created = $this->journal->owner()->asSystem($command)->get();

        $account = AccountResolver::one($created->id)->resolve();
        $this->assertSame(['Work laptop', SignInMethod::Terminal], [$account->label, $account->sign_in_method]);
    }
}
