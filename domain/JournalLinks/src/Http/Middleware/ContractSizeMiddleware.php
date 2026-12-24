<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Middleware;

use Closure;
use Domain\JournalLinks\Http\ContractRefused;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses a question of another journal that is larger than the route reads, and answers it as a program and not as a
 * browser, whatever it requested.
 */
final readonly class ContractSizeMiddleware
{
    /**
     * The bytes in a kilobyte.
     */
    private const int KILOBYTE = 1024;

    /**
     * Measures the question before anything reads it.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @param  string  $kilobytes
     * @return Response
     */
    public function handle(Request $request, Closure $next, string $kilobytes): Response
    {
        $request->headers->set('Accept', 'application/json');

        if (strlen($request->getContent()) > (int) $kilobytes * self::KILOBYTE) {
            throw ContractRefused::tooLarge();
        }

        return $next($request);
    }
}
