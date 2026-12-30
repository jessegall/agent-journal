<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Settings\Enums\CodeTheme;
use App\Http\Support\OwnerCheck;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lets an owner change any setting, and every user the theme of code, which is a matter of taste.
 */
final readonly class SettingGuard
{
    public function __construct(private OwnerCheck $owner) {}

    /**
     * Lets an owner through, and anyone to the theme of code.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->route('setting') !== CodeTheme::SETTING && ! $this->owner->passes()) {
            throw new NotFoundHttpException();
        }

        return $next($request);
    }
}
