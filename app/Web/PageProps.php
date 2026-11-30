<?php

declare(strict_types=1);

namespace App\Web;

use App\Access\Contracts\VisibilityCheck;
use App\Data\Pages\RefusedWindow;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\ComponentTree;
use App\Http\Components\Native\NativeWindow;
use App\Http\Requests\Web\DeclaredPageRequest;
use App\Navigation\Contracts\ClientOwnerAvailability;
use App\Navigation\Contracts\WindowResults;
use App\Reads\Contracts\ReaderRequests;
use App\Support\ClientDeclarations;
use App\Support\VisibilityCheckRunner;
use App\Web\Attributes\Live;
use App\Web\Creation\PageFactory;
use App\Web\Creation\SurfaceAttributeMap;
use App\Web\Creation\SurfaceContexts;
use App\Web\Creation\SurfaceDefinition;
use App\Web\Creation\SurfacePropPolicy;
use App\Web\Creation\WindowFactory;
use App\Web\Data\Pages\UnavailableWindow;
use App\Web\Data\ScheduledSurfaceProp;
use App\Web\Declarations\ComponentSlot;
use App\Web\Declarations\RegisteredPage;
use App\Web\Declarations\RegisteredSection;
use App\Web\Enums\PageDestination;
use App\Web\Values\WindowInstance;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Inertia\ResponseFactory;
use Inertia\SupportsLiveUpdates;
use PhpOption\Option;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The props of a declared page: its own result, each section of its slots as a deferred prop, the record open in the
 * inspector, and on Home one optional prop per window. Every prop runs its visibility checks before any reader, so a
 * forged partial request for a hidden prop is refused.
 */
final readonly class PageProps
{
    /**
     * The props every declared page has, besides one per section and, on Home, one per window.
     */
    public const string TITLE = 'title';

    public const string PAGE = 'page';

    public const string INSPECTOR = 'inspector';

    public const string INSPECTOR_SECTIONS = 'inspectorSections';

    public const string PAGE_KEY = 'pageKey';

    public function __construct(
        private ClientDeclarations $declarations,
        private WindowResults $windowResults,
        private ReaderRequests $readers,
        private SlotContexts $contexts,
        private LiveProps $live,
        private ClientOwnerAvailability $owners,
        private PageFactory $pages,
        private WindowFactory $windows,
        private SurfaceAttributeMap $policies,
        private ResponseFactory $inertia,
        private VisibilityCheckRunner $visibility,
        private SurfaceContexts $surfaceContexts,
        private ComponentTree $componentTree,
    ) {}

    /**
     * A page of its own: its reader reads the plain query.
     *
     * @return array<string, mixed>
     */
    public function forPage(RegisteredPage $page, DeclaredPageRequest $request): array
    {
        $readPage = fn () => $this->ownPageResult($page, $request);
        $policy = $this->policies->forPage($page->surface->type)->prop;

        $props = [
            self::TITLE => $page->page->title,
            self::PAGE => $this->scheduled($this->lazy($readPage, $policy), $policy->live),
        ];

        $component = $page->componentName();
        $props[self::PAGE_KEY] = $page->key;
        $route = $request->route() instanceof Route ? $request->route() : null;

        $props = [
            ...$props,
            ...$this->componentSlots($page, $request, $component),
        ];

        foreach ($this->sectionsOf($page) as $section) {
            if (! $this->owners->isAvailable($section->owner)
                || ! $this->visibility->allow($section->visibilityChecks())) {
                if ($request->selectsProp($component, $section->propName)) {
                    $props[$section->propName] = RefusedWindow::make();
                }

                continue;
            }

            $policy = $this->policies->forType($section->resolver->dataClass)->prop;
            $read = fn () => $this->sectionResult($section, $request, $route);

            // A section of an always-shown slot comes with the page; any other is read in its own deferred group.
            $props[$section->propName] = $this->scheduled(
                $this->lazy($read, $policy, $section->slot->isAlwaysShown ? null : $section->propName),
                $policy->live,
            );
        }

        if ($request->asksFor($component, self::INSPECTOR)
            || ($request->inspectedPage() !== '' && $request->selectsProp($component, self::INSPECTOR))) {
            $props[self::INSPECTOR] = $this->scheduled(Lazy::inertia(fn () => $this->inspectorResult($request)));
        }

        $inspected = $this->inspectedPage($request);
        $sections = $inspected->map($this->sectionsOf(...))->getOrElse([]);

        if ($request->selectsProp($component, self::INSPECTOR_SECTIONS)) {
            $props[self::INSPECTOR_SECTIONS] = fn () => array_values(array_map(
                fn (RegisteredSection $section) => "inspector_{$section->propName}",
                array_filter($sections, fn (RegisteredSection $section) => $this->visibility->allow(
                    $section->visibilityChecks(),
                )),
            ));
        }

        foreach ($sections as $section) {
            $name = "inspector_{$section->propName}";

            if ($request->asksFor($component, $name)) {
                $props[$name] = $this->owners->isAvailable($section->owner) ? $this->scheduled(Lazy::inertia(
                    fn () => $this->sectionResult($section, $request, $this->inspectedRoute($section->host, $request)),
                )) : RefusedWindow::make();
            }
        }

        return $props;
    }

    /**
     * Home's own props beside its page object: the sections of its bar, sent with the page, and one optional prop per
     * window and per copy of a window the visit asks for.
     *
     * @return array<string, mixed>
     */
    public function forHome(DeclaredPageRequest $request, string $component): array
    {
        $home = $this->declarations->page(RegisteredPage::HOME);
        $route = $request->route() instanceof Route ? $request->route() : null;
        $props = [];

        foreach ($this->sectionsOf($home) as $section) {
            $policy = $this->policies->forType($section->resolver->dataClass)->prop;
            $read = fn () => $this->sectionResult($section, $request, $route);
            $props[$section->propName] = $this->scheduled($this->lazy($read, $policy), $policy->live);
        }

        return [
            ...$props,
            ...$this->windowProps($request, $component),
        ];
    }

    /** @return array<string, mixed> */
    private function componentSlots(
        RegisteredPage $page,
        DeclaredPageRequest $request,
        string $component,
        WindowInstance|null $instance = null,
    ): array {
        $props = [];

        foreach ($page->page->componentSlots as $slot) {
            $policy = $this->policies->forType($slot->type);
            $name = $slot->propFor($instance);

            $isSelected = match (true) {
                $policy->prop->isOptional => $request->asksFor($component, $name),
                $request->isPartialFor($component) => $request->selectsProp($component, $name),
                default => $policy->prop->deferred === null,
            };

            $checks = [
                ...$page->visibilityChecks(),
                ...$policy->checks,
            ];

            if (! $this->owners->isAvailable($page->owner) || ! $this->visibility->allow($checks)) {
                if ($isSelected) {
                    $props[$name] = RefusedWindow::make();
                }

                continue;
            }

            $props[$name] = $this->scheduleComponentSlot($slot, $request, $instance, $name, $isSelected, $checks);
        }

        return $props;
    }

    /** @param list<class-string<VisibilityCheck>> $checks */
    private function scheduleComponentSlot(
        ComponentSlot $slot,
        DeclaredPageRequest $request,
        WindowInstance|null $instance,
        string $name,
        bool $isSelected,
        array $checks,
    ): mixed {
        $policy = $this->policies->forType($slot->type);
        $context = $this->surfaceContexts->forVisit($request, window: $instance, tableSlot: $slot->table);
        $reader = $isSelected ? Container::getInstance()->make($slot->reader) : null;
        $input = $reader?->validate($context, $slot);

        $admitted = $this->surfaceContexts->forVisit(
            $request,
            window: $instance,
            slotInput: $input,
            tableSlot: $slot->table,
        );

        $read = fn () => $this->windowResults->slot($name, $slot, $checks, function () use ($reader, $admitted, $slot) {
            $source = $reader ?? Container::getInstance()->make($slot->reader);
            $node = $source->read($admitted, $slot);
            $this->componentTree->assertValid($node);

            return $node;
        });

        return $this->scheduled($this->lazy($read, $policy->prop), $policy->prop->live);
    }

    private function lazy(Closure $read, SurfacePropPolicy $policy, string|null $defaultGroup = null): Lazy
    {
        if ($policy->isOptional) {
            return Lazy::inertia($read);
        }

        $group = $policy->deferred->group ?? $defaultGroup;

        if ($group === null) {
            return Lazy::closure($read);
        }

        return Lazy::inertiaDeferred($read, $group);
    }

    private function scheduled(Lazy $value, Live|null $live = null): mixed
    {
        $prop = ScheduledSurfaceProp::build()->value($value)->finish()->toArray()['value'];

        return match (true) {
            $prop instanceof SupportsLiveUpdates => $this->live->mark($prop, $live),
            $prop instanceof Closure => $this->live->value($prop, $live),
            default => $prop,
        };
    }

    /**
     * Home: one optional prop per window, each reading only its own part of the query, window[full.page.key], one per
     * copy of a window the visit asks for, and one per section of a window's slots.
     *
     * @return array<string, mixed>
     */
    private function windowProps(DeclaredPageRequest $request, string $component): array
    {
        $props = [];

        foreach ($this->declarations->pages() as $page) {
            if ($page->window === null) {
                continue;
            }

            $window = $page->window;
            $policy = $this->policies->forType($window->type);

            $checks = [
                ...$page->visibilityChecks(),
                ...$policy->checks,
            ];

            $instances = [WindowInstance::original($page->key)];
            $sections = $this->sectionsOf($page);
            $copyIds = $request->copiesAskedFor($page->propName);

            foreach ($sections as $section) {
                $copyIds = [
                    ...$copyIds,
                    ...$request->copiesAskedFor($section->propName),
                ];
            }

            foreach ($page->page->componentSlots as $slot) {
                $copyIds = [
                    ...$copyIds,
                    ...$request->copiesAskedFor($slot->prop),
                ];
            }

            foreach (array_slice(array_unique($copyIds), 0, DeclaredPageRequest::COPY_LIMIT) as $copyId) {
                $instances[] = WindowInstance::copy($page->key, $copyId);
            }

            foreach ($instances as $instance) {
                $name = $instance->prop($page->propName);
                $isSelected = $request->asksFor($component, $name);

                $selectedSections = array_filter($sections, fn (RegisteredSection $section) => $request->asksFor(
                    $component,
                    $instance->prop($section->propName),
                ));

                $selectedSlots = array_filter($page->page->componentSlots, fn (ComponentSlot $slot) => $request->asksFor(
                    $component,
                    $slot->propFor($instance),
                ));

                if (! $isSelected && $selectedSections === [] && $selectedSlots === []) {
                    continue;
                }

                $available = $this->owners->isAvailable($page->owner)
                    && ($instance->copyId === null || $policy->isCopyScoped)
                    && $this->visibility->allow($checks);

                if ($isSelected) {
                    $props[$name] = $available ? $this->scheduled(
                        $this->lazy(fn () => $this->windowResult($page, $window, $request, $instance), $policy->prop),
                        $policy->prop->live,
                    ) : RefusedWindow::make();
                }

                foreach ($selectedSections as $section) {
                    $sectionName = $instance->prop($section->propName);

                    $props[$sectionName] = $available && $this->owners->isAvailable($section->owner)
                        ? $this->scheduled(Lazy::inertia(
                            fn () => $this->sectionResult($section, $request, null, $instance),
                        ))
                        : RefusedWindow::make();
                }

                if ($available && $selectedSlots !== []) {
                    $props = [
                        ...$props,
                        ...$this->componentSlots($page, $request, $component, $instance),
                    ];
                } elseif (! $available) {
                    foreach ($selectedSlots as $slot) {
                        $props[$slot->propFor($instance)] = RefusedWindow::make();
                    }
                }
            }
        }

        return $props;
    }

    /**
     * A page of its own whose record is unavailable answers 404 at its address, the same for a missing record and one
     * outside the user's scope; in a window or the inspector the same record reads as unavailable instead.
     */
    private function ownPageResult(RegisteredPage $page, DeclaredPageRequest $request): Data
    {
        $result = $this->pageResult(
            $page,
            'page',
            fn () => $request->visit([
                ...$request->plainQuery(),
                ...$request->declaredQuery($page->page->windowFields),
                ...$request->windowFields($page->key),
            ]),
        );

        if ($result instanceof UnavailableWindow) {
            throw new NotFoundHttpException();
        }

        return $result;
    }

    /** @param Closure(): Request $visit */
    private function pageResult(RegisteredPage $page, string $place, Closure $visit): Data
    {
        return $this->windowResults->surface(
            $page->key,
            "{$place} {$page->key}",
            $page->visibilityChecks(),
            $page->surface,
            fn () => $this->pages->create($page->surface->type, $visit()),
        );
    }

    private function windowResult(
        RegisteredPage $page,
        SurfaceDefinition $window,
        DeclaredPageRequest $request,
        WindowInstance $instance,
    ): Data {
        $policy = $this->policies->forType($window->type);

        return $this->windowResults->surface(
            $page->key,
            'window '.$instance->name(),
            [...$page->visibilityChecks(), ...$policy->checks],
            $window,
            function () use ($window, $request, $instance, $policy): Data {
                $made = $this->windows->create($window->type, $request->windowVisit($instance), window: $instance);
                $policy->assertRows($made);

                if ($made instanceof NativeWindow) {
                    $this->policies->forType($made->props::class)->assertRows($made->props);
                }

                return $made;
            },
        );
    }

    /**
     * The record open in the inspector, named by ?inspect=<full page key> and the record page's route parameters in the
     * query; the record page's reader reads them as its own route. Nothing open, or an unknown or ordinary page, gives
     * no inspector.
     */
    private function inspectorResult(DeclaredPageRequest $request): Data|null
    {
        $page = $this->inspectedPage($request);

        if ($page->isEmpty()) {
            return null;
        }

        $record = $page->get();

        if (! $this->owners->isAvailable($record->owner)) {
            return RefusedWindow::make();
        }

        return $this->pageResult(
            $record,
            'inspector',
            fn () => $request->visit($request->windowFields(self::INSPECTOR), $this->inspectedRoute($record, $request)),
        );
    }

    /**
     * The record page the visit opens in the inspector: an inspector page of an available owner, or none.
     *
     * @return Option<RegisteredPage>
     */
    private function inspectedPage(DeclaredPageRequest $request): Option
    {
        return $this->declarations->pageOrNone($request->inspectedPage())->filter(
            fn (RegisteredPage $found) => $found->page->opensIn === PageDestination::Inspector
                && $this->owners->isAvailable($found->owner),
        );
    }

    /**
     * The inspected record page's own route, bound to the route arguments the query names for it.
     */
    private function inspectedRoute(RegisteredPage $record, DeclaredPageRequest $request): Route
    {
        $routeArguments = array_map($request->parameter(...), $record->path->parameters);
        $route = new Route(['GET'], $record->uri, []);

        $route->bind(
            Request::create(
                '/'.strtr(
                    $record->uri,
                    array_combine(
                        array_map(fn (string $name) => '{'.$name.'}', $record->path->parameters),
                        $routeArguments,
                    ),
                ),
            ),
        );

        return $route;
    }

    /**
     * A section's result, read in the context its slot hands it from the route of the page it is mounted on; nothing
     * open gives no result, and a record the user may not read reads as unavailable.
     */
    private function sectionResult(
        RegisteredSection $section,
        DeclaredPageRequest $request,
        Route|null $route,
        WindowInstance|null $instance = null,
    ): Data|null {
        $argument = $this->contexts->argumentFor($section->slot, $request, $route, $instance);

        if ($argument->isEmpty()) {
            return null;
        }

        return $this->windowResults->result(
            $section->key,
            $section->visibilityChecks(),
            $section->resolver,
            function () use ($section, $request, $route, $instance, $argument): Data {
                $visit = $instance === null
                    ? $request->visit($request->plainQuery(), $route)
                    : $request->windowVisit($instance);

                $reader = $this->readers->sectionReader($section->key, $section->resolver, $visit);
                $part = $reader->read($this->contexts->contextFor($section->slot, $argument->get()));

                if ($part instanceof Component) {
                    $this->componentTree->assertValid($part);
                }

                return $part;
            },
        );
    }

    /**
     * @return list<RegisteredSection>
     */
    private function sectionsOf(RegisteredPage $page): array
    {
        return array_values(
            array_filter(
                $this->declarations->sections(),
                fn (
                    RegisteredSection $section,
                ) => $section->host->key === $page->key && $this->owners->isAvailable($section->owner),
            ),
        );
    }
}
