<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use Closure;
use Illuminate\Http\Request;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * A setup page's Back visit asks for its page to slide in from the left; the side is flashed, so the page that
 * opens reads it, also after a redirect.
 *
 * @deprecated
 */
final readonly class SetupSlideFlash
{
    public const string HEADER = 'X-Setup-Slide';

    public const string FLASH_KEY = 'setupSlide';

    public function __construct(private ResponseFactory $inertia) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->headers->has(self::HEADER)) {
            return $next($request);
        }

        $this->inertia->flash(self::FLASH_KEY, $request->headers->get(self::HEADER));

        return $next($request);
    }
}
