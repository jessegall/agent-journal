<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Play;

use App\Http\Contracts\RouteWall;
use App\Http\Contracts\WalledAnswer;
use Illuminate\Http\Request;
use Override;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only what the door answered itself leave it, without a cookie: a fault or a refusal of the journal becomes the
 * fixed line.
 */
final readonly class PlayWall implements RouteWall
{
    #[Override]
    public function answer(Request $request, Response $response): Response
    {
        $sent = $response instanceof WalledAnswer ? $response : PlayAnswer::refused();

        foreach ($sent->headers->getCookies() as $cookie) {
            $sent->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
        }

        return $sent;
    }
}
