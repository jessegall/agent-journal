<?php

declare(strict_types=1);

namespace App\Http\View\Home;

use App\Http\Requests\Web\DeclaredPageRequest;
use App\Web\PageProps;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;

/**
 * Home's props beside its page object whose names depend on the visit: the sections of its bar, and one optional prop
 * per window and per copy of a window that the visit asks for.
 */
final readonly class HomeWindows implements ProvidesInertiaProperties
{
    public function __construct(private PageProps $props, private DeclaredPageRequest $request) {}

    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return $this->props->forHome($this->request, $context->component);
    }
}
