<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives each cookie of this journal a name no other journal has. A browser shares the cookies of a host between its
 * ports, so signing in to a second journal on the same machine would take the place of the first one's.
 */
final readonly class KeepOwnCookies
{
    /**
     * The cookie a page reads itself to send back with a form, so it keeps the name the page knows.
     */
    private const string FORM_TOKEN = 'XSRF-TOKEN';

    public function __construct(
        #[Config('session.cookie')]
        private string $sessionCookie,
    ) {}

    /**
     * Reads the cookies under their own names and sends new ones under those. One without an own name stands for itself,
     * as a browser kept it before.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $prefix = "{$this->sessionCookie}-";

        foreach ($request->cookies->all() as $name => $value) {
            if (Str::startsWith($name, $prefix)) {
                $request->cookies->set(Str::after($name, $prefix), $value);
            }
        }

        $response = $next($request);

        foreach ($response->headers->getCookies() as $cookie) {
            if ($this->hasOwnName($cookie->getName())) {
                continue;
            }

            $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());

            $response->headers->setCookie($this->renamed($cookie));
        }

        return $response;
    }

    /**
     * The name the browser keeps the cookie under.
     */
    public function nameOf(string $cookie): string
    {
        return "{$this->sessionCookie}-{$cookie}";
    }

    /**
     * Whether the name is that of this journal already, or one the page looks for.
     */
    private function hasOwnName(string $name): bool
    {
        return $name === self::FORM_TOKEN || Str::startsWith($name, $this->sessionCookie);
    }

    /**
     * The same cookie under the own name.
     */
    private function renamed(Cookie $cookie): Cookie
    {
        return new Cookie(
            $this->nameOf($cookie->getName()),
            $cookie->getValue(),
            $cookie->getExpiresTime(),
            $cookie->getPath(),
            $cookie->getDomain(),
            $cookie->isSecure(),
            $cookie->isHttpOnly(),
            $cookie->isRaw(),
            $cookie->getSameSite(),
            $cookie->isPartitioned(),
        );
    }
}
