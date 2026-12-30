<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Authorization\RecordAuthorizer;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Actions\Contracts\ActionOffer;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Enums\PageActionMethod;
use App\Http\Support\PageVisibilityReader;
use App\Http\Support\RouteClass;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Whether a viewer may take an action a page offers. The policies of the dialog, the command or the controller it reaches
 * decide. The guards of a command are not asked here, so a page leaves out by itself what only a guard refuses.
 */
#[Scoped]
final readonly class PageActionAccess
{
    public function __construct(
        private HandlerRegistry $handlers,
        private Router $router,
        private JournalOwners $owners,
        private RecordAuthorizer $records,
        private ReflectorFactory $reflectors,
        private PageVisibilityReader $visibility,
    ) {}

    /**
     * The page, menu or setting with only the actions the viewer may take.
     *
     * @template TOffer of ActionOffer
     *
     * @param  TOffer  $offer
     * @param  Actor  $viewer
     * @return TOffer
     */
    public function limit(ActionOffer $offer, Actor $viewer): ActionOffer
    {
        return $offer->offering($this->allows(?, $viewer));
    }

    /**
     * Whether the viewer may open the dialog of the action, or run what its address reaches.
     */
    public function allows(PageActionData $action, Actor $viewer): bool
    {
        foreach ($action->dialog as $dialog) {
            return $this->allowsDialog($dialog, $viewer);
        }

        foreach ($action->href->filter(static fn (): bool => $action->method->isNot(PageActionMethod::Get)) as $href) {
            return $this->allowsAddress($href, $viewer);
        }

        foreach ($action->href as $href) {
            return $this->visibility->seesAddress($viewer, $href);
        }

        return true;
    }

    /**
     * Whether the viewer may use the page or the controller on the record its address names.
     *
     * @param  class-string  $class
     * @param  array<string, mixed>  $parameters
     * @param  Actor  $viewer
     * @return bool
     */
    public function allowsClass(string $class, array $parameters, Actor $viewer): bool
    {
        $recordIds = array_filter($parameters, is_string(...));

        if (count($recordIds) !== 1) {
            return true;
        }

        return $this->allowsRecord($class, array_first($recordIds), $viewer);
    }

    /**
     * Whether the viewer may open the dialog; one that names no record is open.
     */
    private function allowsDialog(DialogReferenceData $dialog, Actor $viewer): bool
    {
        foreach ($dialog->recordId as $recordId) {
            return $dialog->class
                ->map($this->allowsRecord(?, $recordId, $viewer))
                ->getOrElse(true);
        }

        return true;
    }

    /**
     * Whether the viewer may post to the address; one that no route of the journal answers is open.
     */
    private function allowsAddress(string $href, Actor $viewer): bool
    {
        $sent = Request::create($href, Request::METHOD_POST);

        foreach ($this->routeOf($sent) as $route) {
            if ($route->getName() === ReaderActionAddress::ROUTE) {
                return $this->allowsCommand($route, $sent, $viewer);
            }

            return RouteClass::of($route)
                ->map($this->allowsClass(?, $route->parameters(), $viewer))
                ->getOrElse(true);
        }

        return true;
    }

    /**
     * The route that answers the request, with its values. It is a copy, as the route itself may answer the page now.
     *
     * @param  Request  $sent
     * @return Option<Route>
     */
    private function routeOf(Request $sent): Option
    {
        $routes = $this->router->getRoutes()->get(Request::METHOD_POST);
        $found = array_find($routes, static fn (Route $route): bool => $route->matches($sent));

        return Option::fromValue($found)->map(static fn (Route $route): Route => (clone $route)->bind($sent));
    }

    /**
     * Whether the viewer may run the command the address names, on the records it names.
     */
    private function allowsCommand(Route $route, Request $sent, Actor $viewer): bool
    {
        foreach (self::valueIn($route, 'command')->flatMap($this->handlers->commandNamed(...)) as $command) {
            $isForOwners = $this->reflectors->make($command)->findAttribute(PageCommand::class)
                ->filter(static fn (PageCommand $page): bool => $page->access->is(PageAccess::Owners))
                ->isDefined();

            if ($isForOwners) {
                return $this->owners->includes($viewer);
            }

            foreach ($this->policiesOf($command) as $policy) {
                $recordId = $this->commandRecordOf($command, $policy, $route, $sent);

                if (! $recordId->map($this->records->allows($viewer, $policy, ?))->getOrElse(true)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * The id the address gives the command for the record the policy decides about: the value named for it, or the record
     * of the address itself.
     *
     * @param  class-string  $command
     * @param  Policy  $policy
     * @param  Route  $route
     * @param  Request  $sent
     * @return Option<string>
     */
    private function commandRecordOf(string $command, Policy $policy, Route $route, Request $sent): Option
    {
        foreach ($this->reflectors->make($command)->properties() as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                if ($target->class === $policy->model) {
                    $named = $sent->string($target->argumentName())->toString();

                    return Option::fromValue($named)->orElse(self::valueIn($route, 'target'));
                }
            }
        }

        return new None();
    }

    /**
     * The text the address gives the parameter of the route; none for one it leaves out.
     *
     * @param  Route  $route
     * @param  string  $parameter
     * @return Option<string>
     */
    private static function valueIn(Route $route, string $parameter): Option
    {
        $value = $route->parameter($parameter);

        if (is_string($value)) {
            return new Some($value);
        }

        return new None();
    }

    /**
     * Whether every policy the class names allows the viewer the record.
     *
     * @param  class-string  $class
     * @param  string  $recordId
     * @param  Actor  $viewer
     * @return bool
     */
    private function allowsRecord(string $class, string $recordId, Actor $viewer): bool
    {
        return array_all($this->policiesOf($class), $this->records->allows($viewer, ?, $recordId));
    }

    /**
     * The policies the class names that decide about a record; making a new one needs none.
     *
     * @param  class-string  $class
     * @return list<Policy>
     */
    private function policiesOf(string $class): array
    {
        $named = [...$this->reflectors->make($class)->attributes(Policy::class)];

        $deciding = array_filter(
            $named,
            static fn (Policy $policy): bool => $policy->ability->isNot(Authorize::Create),
        );

        return array_values($deciding);
    }
}
