<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way to sign in to a provider, as the add account dialog offers it: a pasted secret or the provider's own login,
 * with its title, its line, what it bills and the label of what is pasted.
 */
#[TypeScript]
final class AccountSignInData extends JournalData
{
    /**
     * @param  string  $value
     * @param  bool  $isLogin
     * @param  bool  $opensPage  whether the provider's page opens by itself, as there is nothing to copy first
     * @param  string  $title
     * @param  string  $line
     * @param  string  $aside
     * @param  Option<string>  $secretLabel  the label of what is pasted; none for a login
     * @param  list<string>  $steps  what the user does to get the secret, in order
     * @param  Option<string>  $command  the command the steps name, shown to copy; none without one
     */
    public function __construct(
        public readonly string $value,
        public readonly bool $isLogin,
        public readonly bool $opensPage,
        public readonly string $title,
        public readonly string $line,
        public readonly string $aside,
        public readonly Option $secretLabel,
        public readonly array $steps,
        public readonly Option $command,
    ) {}

    /**
     * A sign-in by a pasted secret, with the steps that get it and the command they name.
     *
     * @param  string  $title
     * @param  string  $line
     * @param  string  $aside
     * @param  string  $secretLabel
     * @param  list<string>  $steps
     * @param  Option<string>  $command
     * @return self
     */
    public static function bySecret(
        string $title,
        string $line,
        string $aside,
        string $secretLabel,
        array $steps,
        Option $command,
    ): self {
        return new self(
            'secret',
            false,
            false,
            $title,
            $line,
            $aside,
            new Some($secretLabel),
            $steps,
            $command,
        );
    }

    /**
     * A sign-in on the provider's page, which opens by itself and gives a code to paste here.
     */
    public static function byLogin(string $title, string $line): self
    {
        return self::login($title, $line, true);
    }

    /**
     * A sign-in with a code that is copied here first, and entered on the provider's page.
     */
    public static function byDeviceCode(string $title, string $line): self
    {
        return self::login($title, $line, false);
    }

    /**
     * A sign-in by the provider's own login, run for the user.
     */
    private static function login(string $title, string $line, bool $opensPage): self
    {
        return new self(
            'login',
            true,
            $opensPage,
            $title,
            $line,
            __('core.engine.drivers.accounts.sign_in.by_login.aside'),
            None::create(),
            [],
            None::create(),
        );
    }
}
