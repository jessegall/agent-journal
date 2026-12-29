<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Http\Support\JoinLink;
use App\Models\User;
use Illuminate\Support\Str;
use Override;
use Tests\PageActions\PressesPageActions;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Attributes\WritesRecords;

/**
 * Every page for someone who has yet to sign in, opened from the others.
 */
#[WalkerTest]
final class SignInPageSwitchTest extends PageSwitchTestCase
{
    use PressesPageActions;
    use OpensSecondRecords;

    #[Override]
    protected static function opens(string $address): bool
    {
        return in_array(explode('/', $address)[0], ['join', 'login'], true);
    }

    #[Override]
    protected function openJournal(string $address): void
    {
        $this->newActor();
    }

    #[Override]
    protected function canBeShown(string $address): bool
    {
        return $this->get($address)->isOk();
    }

    #[Override]
    protected function recordAt(string $address, array $records): string
    {
        // The link holds the user's id with the signature behind it.
        return Str::after($this->domain(JoinLink::class)->to($this->invitedUser()), '/join/');
    }

    /**
     * A user who was invited and did not join yet.
     */
    #[WritesRecords('a user who did not join yet, while every user a test makes has')]
    private function invitedUser(): User
    {
        $user = $this->newActor();

        $user->forceFill(['joined_at' => null])->saveQuietly();

        return $user;
    }
}
