<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Examples\ExampleAddress;
use App\Http\Examples\ExampleId;
use App\Http\Examples\Exceptions\ExampleRefused;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Refuses every change a user makes from an example, but signing out, and every request that names a made-up record
 * outside the examples.
 */
final readonly class HoldExampleChanges
{
    /**
     * The header the browser puts on each request it makes while an example is open.
     */
    public const string HEADER = 'Journal-Example';

    /**
     * The name of the route that always works.
     */
    private const string SIGN_OUT = 'logout';

    /**
     * Passes the request on when it changes nothing from an example and names no made-up record.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isFromDriver($request) || $request->routeIs(self::SIGN_OUT)) {
            return $next($request);
        }

        $changes = ! $request->isMethodSafe();

        if ($changes && $this->comesFromExample($request)) {
            throw ExampleRefused::change();
        }

        if ($request->routeIs(ExampleAddress::ROUTES.'*') || ! $this->namesExample($request)) {
            return $next($request);
        }

        $refusal = $changes ? ExampleRefused::change() : new NotFoundHttpException();

        throw $refusal;
    }

    /**
     * Whether a driver sent the request, whose texts are no ids: it carries a token, or nobody is signed in.
     */
    private function isFromDriver(Request $request): bool
    {
        return $request->bearerToken() !== null || $request->user() === null;
    }

    /**
     * Whether the browser says the request comes from an example: in the header of the journal's own pages, or in the
     * address it names by itself, also for a request a page makes past them.
     */
    private function comesFromExample(Request $request): bool
    {
        if ($request->hasHeader(self::HEADER)) {
            return true;
        }

        $from = (string) parse_url((string) $request->headers->get('Referer'), PHP_URL_PATH);

        return ExampleAddress::pagePathOf($from) !== $from;
    }

    /**
     * Whether the address, the query or the body of the request names a made-up record.
     */
    private function namesExample(Request $request): bool
    {
        $isFound = false;
        $values = [...$request->route()->originalParameters(), $request->input()];

        array_walk_recursive($values, static function (mixed $value) use (&$isFound): void {
            $isFound = $isFound || ExampleId::is($value);
        });

        return $isFound;
    }
}
