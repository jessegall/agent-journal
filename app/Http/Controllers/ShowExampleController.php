<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Examples\Contracts\PageExample;
use App\Http\Examples\Data\ExampleFrameData;
use App\Http\Examples\ExampleMenuReader;
use App\Http\Menus\Data\MenuReplyData;
use App\Http\Pages\PageObject;
use App\Http\Requests\ExampleShowRequest;
use App\Http\Screens\PageRouteReader;
use App\Http\Support\PageVisibilityReader;
use Illuminate\Container\Container;
use Inertia\OptionalProp;
use Inertia\Response;
use Inertia\ResponseFactory;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Draws a page with the made-up content of its example, by the component that draws the page itself.
 */
final readonly class ShowExampleController
{
    /**
     * The default of the route that names the class of the example.
     */
    public const string EXAMPLE = 'exampleClass';

    /**
     * The default of the route that names the class of the page.
     */
    public const string PAGE = 'examplePage';

    public function __construct(
        private ResponseFactory $inertia,
        private Container $app,
        private PageRouteReader $routes,
        private PageVisibilityReader $visibility,
        private CurrentActor $current,
    ) {}

    /**
     * The page as its example fills it, with the record of the address open.
     */
    public function __invoke(ExampleShowRequest $request, ExampleMenuReader $menus): Response
    {
        $defaults = $request->route()->defaults;

        /**
         * @var class-string<PageObject> $class
         */
        $class = $defaults[self::PAGE];
        $path = $this->routes->routeOf($class)->path;

        if (! $this->visibility->seesAddress($this->current->actor(), $path)) {
            throw new NotFoundHttpException();
        }

        $example = $this->app->make($defaults[self::EXAMPLE]);
        $page = $class::from();
        $opened = $request->openedKey();

        self::assertOpens($example, $opened);

        $values = array_map(Option::plainValueOf(...), $example->values($page, $opened));

        return $this->inertia->render($page->component(), [
            'breadcrumbs' => [],
            'hasTopBar' => false,
            ...$values,
            'example' => ExampleFrameData::around($example, $path),
            'menuReply' => new OptionalProp(static fn (): MenuReplyData => $menus->replyFrom($example)),
        ]);
    }

    /**
     * Refuses an address that names a record the example does not have.
     *
     * @param  PageExample  $example
     * @param  Option<string>  $opened
     */
    private static function assertOpens(PageExample $example, Option $opened): void
    {
        foreach ($opened as $key) {
            if (! in_array($key, $example->openedKeys(), true)) {
                throw new NotFoundHttpException();
            }
        }
    }
}
