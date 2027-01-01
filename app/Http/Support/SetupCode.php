<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Attributes\ConfigOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cookie\Factory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The code in the address the installer prints on a server, which the browser that makes the first account keeps in a
 * cookie. A journal on your own machine has none.
 */
#[Scoped]
final readonly class SetupCode
{
    /**
     * The cookie that holds the code.
     */
    private const string COOKIE = 'setup_code';

    /**
     * How long, in minutes, the browser keeps it.
     */
    private const int MINUTES = 1440;

    /**
     * @param  Factory  $cookies
     * @param  Option<string>  $code
     */
    public function __construct(
        private Factory $cookies,
        #[ConfigOption('journal.setup_code')]
        private Option $code = new None(),
    ) {}

    /**
     * Whether the request may make the first account: it carries the code, or this journal has none.
     */
    public function allows(Request $request): bool
    {
        $given = $request->cookie(self::COOKIE);

        return $this->code
            ->filterNot(fn (): bool => is_string($given) && $this->isRight($given))
            ->isEmpty();
    }

    /**
     * Whether this is the code of the journal.
     */
    public function isRight(string $given): bool
    {
        return $this->code->filter(hash_equals(?, $given))->isDefined();
    }

    /**
     * The cookie with the code somebody opened the setup with, right or wrong.
     */
    public function cookieWith(string $given): Cookie
    {
        return $this->cookies->make(self::COOKIE, $given, self::MINUTES);
    }

    /**
     * The cookie that lets a browser make the first account again after a factory reset.
     */
    public function cookie(): Cookie
    {
        return $this->cookieWith($this->code->getOrElse('none'));
    }
}
