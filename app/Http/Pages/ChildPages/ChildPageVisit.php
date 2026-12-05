<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages;

use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Inertia\DeferProp;
use Inertia\OptionalProp;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A partial visit whose placeholder names the address shown, such as __child_page:/agents/7/sessions: to a child page of
 * the record shown, such as another tab of the same agent, only the child page's properties are read and the browser
 * keeps the rest; any other visit is sent whole.
 */
final readonly class ChildPageVisit
{
    /**
     * What the browser's child page visit asks for beside any props it names, followed by a colon and the address it
     * shows; only the server can fill it in.
     */
    public const string PROPERTIES_PLACEHOLDER = '__child_page';

    /**
     * The Inertia props a page reads only when a reload names them.
     */
    private const array READ_ON_REQUEST = [OptionalProp::class, DeferProp::class];

    public function __construct(private Router $router, private ReflectorFactory $reflectors) {}

    /**
     * Fills the placeholder with the properties the child page declares itself when the address shown is of the same
     * record, beside the names the visit gave itself; any other visit gets only those names, or the whole page.
     *
     * @param  class-string<ChildPage>  $page
     */
    public function restrictTo(Request $request, string $page): void
    {
        $requested = RequestedProps::of($request);

        if (! $requested->holdsPlaceholder()) {
            return;
        }

        $childProperties = $this->childPropertiesFor($request, $page, $requested->shownAddress());
        $requested->fillPlaceholderWith($childProperties);
    }

    /**
     * The child page's properties when the address shown is of the same record, and none otherwise.
     *
     * @param  class-string<ChildPage>  $page
     * @return list<string>
     */
    private function childPropertiesFor(Request $request, string $page, string $shownAddress): array
    {
        if (! $this->showsSameRecord($request, $shownAddress)) {
            return [];
        }

        return $this->childPropertiesOf($page);
    }

    /**
     * Whether every route value of the destination is the same in the address shown, such as agent 7 on both its
     * Sessions tab and its terminal; a visit from the list alone or to another record is not.
     */
    private function showsSameRecord(Request $request, string $shownAddress): bool
    {
        $destination = $request->route();

        if (! $destination instanceof Route) {
            return false;
        }

        try {
            $shown = $this->router->getRoutes()->match(Request::create($shownAddress));
        } catch (HttpException) {
            return false;
        }

        $values = $destination->originalParameters();

        return array_intersect_assoc($values, $shown->originalParameters()) === $values;
    }

    /**
     * The public properties a child page and the child page layouts it extends declare, leaving out those of the page
     * it opens over, such as the list it shares.
     *
     * @param  class-string<ChildPage>  $page
     * @return list<string>
     */
    private function childPropertiesOf(string $page): array
    {
        $childClasses = array_filter($this->reflectors->make($page)->lineage(), $this->isChildPage(...));
        $declared = array_merge(...array_map($this->declaredPropertiesOf(...), $childClasses));
        $shown = array_filter($declared, $this->isShownProperty(...));

        return array_values(array_map($this->nameOf(...), $shown));
    }

    /**
     * @param  Reflector<object>  $class
     */
    private function isChildPage(Reflector $class): bool
    {
        return $class->implements(ChildPage::class);
    }

    /**
     * @param  Reflector<object>  $class
     * @return list<ReflectedProperty>
     */
    private function declaredPropertiesOf(Reflector $class): array
    {
        return $class->declaredProperties();
    }

    /**
     * A public property the page sends with itself; one read only when a reload requests it by name, such as the tool
     * call a line opens, stays out.
     */
    private function isShownProperty(ReflectedProperty $property): bool
    {
        $classNames = $property->type()->map($this->classNamesOf(...))->getOrElse([]);
        $isReadOnRequest = array_intersect($classNames, self::READ_ON_REQUEST) !== [];

        return $property->isPublic() && ! $property->isStatic() && ! $isReadOnRequest;
    }

    /**
     * @return list<string>
     */
    private function classNamesOf(DeclaredType $type): array
    {
        return $type->classNames();
    }

    private function nameOf(ReflectedProperty $property): string
    {
        return $property->name();
    }
}
