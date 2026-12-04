<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Contracts\LivePageProps;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Inertia\ResponseFactory;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpFoundation\Response;

/**
 * A page's data that renders itself: it names its Inertia component and the props a page change reloads, so a page
 * action returns the page object and nothing else.
 */
abstract class PageObject extends Data
{
    /**
     * The Inertia component that draws the page.
     */
    abstract public function component(): string;

    /**
     * The props a page change reloads while the page is open; none by default.
     *
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return [];
    }

    /**
     * Props beside the page object's own, such as a live read of data another part keeps; none by default.
     *
     * @return array<string, mixed>
     */
    protected function extraProps(LivePageProps $live): array
    {
        return [];
    }

    /**
     * The browser tab's title, when the page names one beside its layout.
     */
    protected function tabTitle(): string|null
    {
        return null;
    }

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $container = Container::getInstance();
        $live = $container->make(LivePageProps::class);
        $props = $this->propsWith($live);
        $response = $container->make(ResponseFactory::class)->render($this->component(), $props);
        $response->with($this->extraProps($live));
        $title = $this->tabTitle();

        if ($title !== null) {
            $response->with('title', $title);
        }

        return $response->toResponse($request);
    }

    /**
     * The page as it renders: itself, or its live props marked live for the viewer when it has any.
     *
     * @return self|array<string, mixed>
     */
    private function propsWith(LivePageProps $live): self|array
    {
        $liveProps = $this->liveProps();

        if ($liveProps === []) {
            return $this;
        }

        return $live->page($this, $liveProps);
    }
}
