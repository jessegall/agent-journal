<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http;

use App\Http\Contracts\RouteWall;
use App\Http\Contracts\WalledAnswer;
use Illuminate\Http\Request;
use Override;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only what the address of screens answered itself leave it: a fault, a refusal of the journal or a redirect
 * becomes the fixed line.
 */
final readonly class ScreenWall implements RouteWall
{
    #[Override]
    public function answer(Request $request, Response $response): Response
    {
        $sent = $response instanceof WalledAnswer ? $response : ScreenLine::Refused->answer();

        ScreenHeaders::apply($sent);

        return $sent;
    }
}
