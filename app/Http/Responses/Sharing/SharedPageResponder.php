<?php

declare(strict_types=1);

namespace App\Http\Responses\Sharing;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Exceptions\ShareReadLimited;
use App\Sharing\Support\SharedPage;
use App\Support\MarkdownText;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The share listener's answers, all from fixed templates: a shared page, a neutral not-available page for a denial
 * or a refusal, and a neutral failure page for anything else. None of them names the link, the token or the cause.
 */
final readonly class SharedPageResponder
{
    public function __construct(
        private SharingAssetManifest $assets,
        private Factory $views,
    ) {}

    public function page(SharedPage $page): Response
    {
        if (! $this->isAllowed($page)) {
            return $this->unavailable();
        }

        return $this->rendered('sharing.page', 200, [
            'page' => $page,
            'bodyHtml' => MarkdownText::publicHtmlOf($page->body),
            'stylesheet' => $this->assets->stylesheet(),
        ]);
    }

    /**
     * Too many reads wait a minute, a refusal or a denial is not available, and any other failure, such as a database
     * or audit failure, is a failure.
     */
    public function forFailure(Throwable $failure): Response
    {
        return match (true) {
            $failure instanceof ShareReadLimited => $this->refused(429),
            $failure instanceof HttpExceptionInterface => $this->refused($failure->getStatusCode()),
            $failure instanceof CommandRefusal => $this->unavailable(),
            default => $this->rendered('sharing.failed', 503),
        };
    }

    public function refused(int $status): Response
    {
        return $this->rendered('sharing.unavailable', $status);
    }

    private function unavailable(): Response
    {
        return $this->refused(404);
    }

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    private function rendered(string $view, int $status, array $data = []): Response
    {
        $html = $this->views->make($view, $data)->render();

        return new Response($html, $status);
    }

    private function isAllowed(\App\Sharing\Support\SharedPage $page): bool
    {
        return (bool) ($page->isAllowed);
    }
}
