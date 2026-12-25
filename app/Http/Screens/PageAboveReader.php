<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * Names the page above one whose record is gone, for a page that is open and reads a part of itself again: the page the
 * record stood beside, or else the list it stood in.
 */
final readonly class PageAboveReader
{
    /**
     * The header of the answer that holds the address.
     */
    public const string HEADER = 'Journal-Page-Above';

    public function __construct(private PageAddressReader $addresses) {}

    /**
     * Whether the request reads a part of a page that is open.
     */
    public static function isPartialRead(Request $request): bool
    {
        return $request->hasHeader(Header::PARTIAL_ONLY);
    }

    /**
     * The answer with the list the record of the request stood in; unchanged for any other request.
     */
    public function withListAbove(Response $response, Request $request): Response
    {
        if (! self::isPartialRead($request)) {
            return $response;
        }

        foreach ($this->listAbove($request) as $address) {
            $response->headers->set(self::HEADER, $address);
        }

        return $response;
    }

    /**
     * The address before the first record the address of the request names, with the same filters; none when no page
     * opens there.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    private function listAbove(Request $request): Option
    {
        $route = $request->route();

        if (! $route instanceof Route || ! str_contains($route->uri(), '{')) {
            return new None();
        }

        $path = '/'.trim(Str::before($route->uri(), '{'), '/');
        $query = $request->getQueryString();
        $address = $query === null ? $path : "{$path}?{$query}";

        if ($this->addresses->pageAt($path)->isEmpty()) {
            return new None();
        }

        return new Some($address);
    }
}
