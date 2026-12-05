<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Contracts\LivePageProps;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Inertia\LiveProp;
use Inertia\ResponseFactory;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpFoundation\Response;

/**
 * A page's data that renders itself: it names its Inertia component, and a property typed LiveProp is read again on
 * the events its Resolver attribute names in `live`, so a page action returns the page object and nothing else.
 */
abstract class PageObject extends Data
{
    /**
     * The Inertia component that draws the page.
     */
    abstract public function component(): string;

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
     * A property's value, read through its live prop when it is one, as the page builds what it shows from it.
     *
     * @template TValue
     *
     * @param  LiveProp|TValue  $property
     * @return TValue
     */
    protected function valueOf(mixed $property): mixed
    {
        if ($property instanceof LiveProp) {
            return $property();
        }

        return $property;
    }

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $container = Container::getInstance();
        $live = $container->make(LivePageProps::class);
        $response = $container->make(ResponseFactory::class)->render($this->component(), $this);
        $response->with($this->extraProps($live));
        $title = $this->tabTitle();

        if ($title !== null) {
            $response->with('title', $title);
        }

        return $response->toResponse($request);
    }
}
