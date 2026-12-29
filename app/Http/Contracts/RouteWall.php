<?php

declare(strict_types=1);

namespace App\Http\Contracts;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides what leaves a walled address, whoever made the answer.
 */
interface RouteWall
{
    /**
     * The answer that is sent in place of the one made for the request.
     */
    public function answer(Request $request, Response $response): Response;
}
