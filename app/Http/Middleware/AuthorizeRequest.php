<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Controllers\RenderPageController;
use App\Http\Exceptions\RecordHidden;
use App\Http\Requests\RecordRequest;
use App\Http\Support\RouteClass;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Refuses a page or an action whose record the signed-in actor may not use, with the same answer as for a record that
 * does not exist.
 */
final readonly class AuthorizeRequest
{
    public function __construct(
        private CurrentActor $current,
        private Gate $gate,
        private Container $app,
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * Passes the request on once the policy of every record its page or controller names allows it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $entry = RouteClass::of($route)->getOrThrow(new NotFoundHttpException());
        $gate = $this->gate->forUser($this->current->actor());

        try {
            foreach ($this->reflectors->make($entry)->attributes(Policy::class) as $policy) {
                $gate->authorize($policy->ability, $this->subjectOf($policy, $route, $entry));
            }
        } catch (ModelNotFoundException|RecordMissing|AuthorizationException $failure) {
            throw RecordHidden::because($failure);
        }

        return $next($request);
    }

    /**
     * What the policy decides about: the class for making a record, or else the record itself.
     *
     * @param  Policy  $policy
     * @param  Route  $route
     * @param  class-string  $entry
     * @return Model|class-string<Model>
     */
    private function subjectOf(Policy $policy, Route $route, string $entry): Model|string
    {
        if ($policy->ability->is(Authorize::Create)) {
            return $policy->model;
        }

        return $this->recordOf($route, $entry, $policy);
    }

    /**
     * The record of the class the route bound, or the one the form request of the page or controller names; that of
     * another domain is found by its id.
     *
     * @param  Route  $route
     * @param  class-string  $entry
     * @param  Policy  $policy
     * @return Model
     */
    private function recordOf(Route $route, string $entry, Policy $policy): Model
    {
        foreach (new Collection($route->parameters())->whereInstanceOf($policy->model) as $bound) {
            return $bound;
        }

        $form = $this->formOf($route, $entry);

        $this->app->scopedIf($form);

        $named = $this->app->make($form);
        $record = $named->record();

        if ($record instanceof ApiRecord) {
            return $policy->recordWith($named->recordId())->getOrThrow(new NotFoundHttpException());
        }

        foreach (new Collection([$record])->whereInstanceOf($policy->model) as $own) {
            return $own;
        }

        throw new NotFoundHttpException();
    }

    /**
     * The form request that names the record: the one property of a page, or the one parameter of a controller.
     *
     * @param  Route  $route
     * @param  class-string  $entry
     * @return class-string<RecordRequest>
     */
    private function formOf(Route $route, string $entry): string
    {
        if (array_key_exists(RenderPageController::PAGE, $route->defaults)) {
            $forms = $this->reflectors
                ->make($entry)
                ->property('request')
                ->namedType()
                ->map(static fn (string $form): array => [$form])
                ->getOrElse([]);
        } else {
            $forms = $this->formsTakenBy($entry);
        }

        if (count($forms) !== 1 || ! $this->reflectors->isSubclassOf($forms[0], RecordRequest::class)) {
            throw new NotFoundHttpException();
        }

        return $forms[0];
    }

    /**
     * The form requests of records the controller takes.
     *
     * @param  class-string  $controller
     * @return list<string>
     */
    private function formsTakenBy(string $controller): array
    {
        $forms = [];

        $action = $this->reflectors->make($controller)->method('__invoke');

        foreach ($action->parameters() as $parameter) {
            foreach ($parameter->typeAssignableTo(RecordRequest::class) as $form) {
                $forms[] = $form;
            }
        }

        return $forms;
    }
}
