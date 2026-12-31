<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnPasswordChecks;

use App\Http\Data\CreationFieldData;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Actions\ConfirmPassword;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Checks the password of the user in every way there is.
 */
final readonly class ClearShelfController
{
    /**
     * Each of these checks a password or a code by itself.
     */
    public function __construct(
        private Hasher $hasher,
        private StatefulGuard $guard,
        private UserProvider $users,
        private string $hash,
        private ConfirmPassword $confirm,
        private TwoFactorAuthenticationProvider $codes,
    ) {}

    public function __invoke(string $password): void
    {
        Hash::check($password, $this->hash);
        $this->hasher->check($password, $this->hash);
        Auth::validate(['password' => $password]);
        Auth::attempt(['password' => $password]);
        $this->guard->validate(['password' => $password]);
        auth()->attempt(['password' => $password]);
        $this->users->validateCredentials(Auth::user(), ['password' => $password]);
        password_verify($password, $this->hash);
        CreationFieldData::password('password', 'Password');
    }
}
