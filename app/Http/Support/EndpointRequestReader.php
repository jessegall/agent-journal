<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Controllers\OpenChildCardController;
use App\Http\Controllers\RenderPageController;
use App\Http\Screens\Attributes\PageRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;

/**
 * Reads which form request belongs to the endpoint a route opens: the one its page names, or its controller takes.
 */
#[Scoped]
final readonly class EndpointRequestReader
{
    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * The form request of the route's page or controller; none when it has none of its own.
     *
     * @param  Route  $route
     * @return Option<class-string<FormRequest>>
     */
    public function requestOf(Route $route): Option
    {
        foreach (RouteClass::of($route) as $entry) {
            if ($this->opensScreen($route)) {
                $reflector = $this->reflectors->make($entry);

                return $reflector->findAttribute(PageRequest::class)
                    ->map(static fn (PageRequest $request): string => $request->class);
            }

            $controller = $route->getControllerClass();

            if ($controller !== null && class_exists($controller)) {
                return $this->requestTakenBy($controller, $route->getActionMethod());
            }
        }

        return None::create();
    }

    /**
     * Whether the route opens the page or floating card named by its defaults.
     */
    private function opensScreen(Route $route): bool
    {
        return array_key_exists(RenderPageController::PAGE, $route->defaults)
            || array_key_exists(OpenChildCardController::CARD, $route->defaults);
    }

    /**
     * The first form request the controller's method takes.
     *
     * @param  class-string  $controller
     * @param  string  $method
     * @return Option<class-string<FormRequest>>
     */
    private function requestTakenBy(string $controller, string $method): Option
    {
        $name = $method === $controller ? '__invoke' : $method;

        $action = $this->reflectors->make($controller)->method($name);

        foreach ($action->parameters() as $parameter) {
            foreach ($parameter->typeAssignableTo(FormRequest::class) as $form) {
                return new Some($form);
            }
        }

        return None::create();
    }
}
