<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

/**
 * Raised when the provider refused the sign-in of an account.
 */
final readonly class AccountSignInRefused extends AccountUpdated {}
