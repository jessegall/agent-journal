<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Support;

use App\Deprecated\Access\Dtos\InboxMemberAuthority;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Navigation\Contracts\MenuRecord;
use App\Deprecated\Http\Navigation\Contracts\RecordMenuBuilder as RecordMenusContract;
use App\Deprecated\Http\Navigation\Declarations\MenuItem;
use App\Deprecated\Http\Navigation\Declarations\NamedMenuRoute;
use App\Deprecated\Http\Navigation\Declarations\RecordMenuChoice;
use App\Deprecated\Http\Navigation\Layout\Data\LayoutMenuData;
use App\Deprecated\Http\Navigation\Layout\Data\LayoutMenuGroupData;
use App\Deprecated\Http\Navigation\Layout\Data\LayoutMenuItemData;
use App\Deprecated\Http\Navigation\Layout\Data\MenuCopyData;
use App\Deprecated\Http\Navigation\Layout\Data\MenuDialogData;
use App\Deprecated\Http\Navigation\Layout\Data\MenuRouteData;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Inboxes\Contracts\InboxMemberRouteRegistry;
use App\Deprecated\Settings\Enums\ActionMethod;
use App\Deprecated\Support\ClientDeclarationSet;
use App\Deprecated\Support\Declarations\Exceptions\InvalidMenuDeclaration;
use App\Deprecated\Support\Declarations\RegisteredMenu;
use App\Deprecated\Support\Declarations\RegisteredMenuItem;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Deprecated\Http\Navigation\Support\ClientOwnerAvailability;
use App\Deprecated\Http\Navigation\Support\SelectedMenuItem;

/**
 * Builds a menu for the actor of this request: the items of every installed domain whose domain and target are on and
 * whose checks allow the actor, each bound to the record given, in groups ordered by their lowest position then key,
 * and items by position then full key, so install order never shows; a group left with no item is dropped.
 *
 * @deprecated
 */
final readonly class RecordMenuBuilder implements RecordMenusContract
{
    public function __construct(
        private ClientDeclarationSet $declarations,
        private ClientOwnerAvailability $owners,
        private UrlGenerator $urls,
        private Router $router,
        private CurrentActor $actors,
        private Container $container,
        private InboxMemberRouteRegistry $memberRoutes,
    ) {}

    public function onRecord(string $menuKey, string $record): LayoutMenuData
    {
        $menu = $this->declarations->menu($menuKey);

        return $this->menuOf($menu, [(string) $menu->recordParameter => $record]);
    }

    public function forViewer(RecordMenuTargetData $target): LayoutMenuData
    {
        $menu = $this->declarations->findRecordMenu($target->key);

        if ($this->hasNoOpenMenu($menu, $target)) {
            throw new NotFoundHttpException();
        }

        $record = $this->subjectOf($menu, $target);

        return $this->menuOf($menu, [(string) $menu->recordParameter => $record->routeValue()], $record);
    }

    public function general(string $menuKey): LayoutMenuData
    {
        return $this->menuOf($this->declarations->menu($menuKey), []);
    }

    /**
     * The menu of the items its owners chose to show, grouped; a group with none left out, groups by their first
     * item's position, items by position then key.
     *
     * @param  array<string, string>  $routeValues
     */
    private function menuOf(RegisteredMenu $menu, array $routeValues, MenuRecord|null $record = null): LayoutMenuData
    {
        $grouped = [];

        foreach ($this->declarations->menuItems($menu->key) as $item) {
            foreach ($this->selected($menu, $item, $record) as $selected) {
                $grouped[$item->menuItem->group][] = $selected;
            }
        }

        $grouped = array_map(fn (array $items) => self::inOrder($items), $grouped);
        $itemsByGroup = $grouped;

        uksort($grouped, fn (int|string $one, int|string $other) => [
            $itemsByGroup[$one][0]->position(),
            (string) $one,
        ] <=> [
            $itemsByGroup[$other][0]->position(),
            (string) $other,
        ]);

        $groupKeys = array_keys($grouped);

        $groups = array_map(
            fn (int|string $group) => $this->groupData($group, $grouped[$group], $routeValues),
            $groupKeys,
        );

        return LayoutMenuData::from(['key' => $menu->key, 'label' => $menu->label, 'groups' => $groups]);
    }

    /**
     * The item with its choice, when the viewer may see it and its owner chose to show it on the record.
     *
     * @return list<SelectedMenuItem>
     */
    private function selected(RegisteredMenu $menu, RegisteredMenuItem $item, MenuRecord|null $record = null): array
    {
        if (! $this->isVisible($menu, $item)) {
            return [];
        }

        $choice = $this->choiceOf($item, $record);

        if ($this->hasNoOpenChoice($choice)) {
            return [];
        }

        return [new SelectedMenuItem($item, $choice)];
    }

    /**
     * What the item does: its declared route, or the choice its resolver makes from the record, none when it refuses
     * or no record was read.
     */
    private function choiceOf(RegisteredMenuItem $item, MenuRecord|null $record = null): RecordMenuChoice|null
    {
        $declared = $item->menuItem;

        if ($declared->route !== null) {
            return new RecordMenuChoice(new NamedMenuRoute($declared->route, routeValues: $declared->routeValues));
        }

        if ($this->hasIncompleteRecordChoice($record, $declared)) {
            return null;
        }

        $made = $this->container->make($declared->choice, ['subject' => $record])->resolve();

        if ($this->isRecordMenuChoice($made)) {
            return $made;
        }

        return null;
    }

    /**
     * Whether an inbox member may use the route the choice opens or sends; the owner may use every route.
     */
    private function isRouteOpen(RecordMenuChoice $choice): bool
    {
        if ($this->usesDeclaredOperation($choice)) {
            return true;
        }

        return $this->memberRoutes->admits($choice->operation->name);
    }

    /**
     * @param  list<SelectedMenuItem>  $items
     * @param  array<string, string>  $routeValues
     */
    private function groupData(int|string $group, array $items, array $routeValues): LayoutMenuGroupData
    {
        $itemData = array_map(fn (SelectedMenuItem $item) => $this->itemData($item, $routeValues), $items);

        return LayoutMenuGroupData::from(['key' => (string) $group, 'items' => $itemData]);
    }

    /**
     * The items of one group by their position, then their key.
     *
     * @param  list<SelectedMenuItem>  $items
     * @return list<SelectedMenuItem>
     */
    private static function inOrder(array $items): array
    {
        usort($items, fn (SelectedMenuItem $one, SelectedMenuItem $other) => $one->order() <=> $other->order());

        return $items;
    }

    /**
     * @param  array<string, string>  $routeValues
     */
    private function itemData(SelectedMenuItem $selected, array $routeValues): LayoutMenuItemData
    {
        $choice = $selected->choice;

        return LayoutMenuItemData::from([
            'key' => $selected->key(),
            'label' => $selected->label(),
            'operation' => $this->operationOf($choice, $routeValues),
            'icon' => $selected->icon(),
            'disabledReason' => $choice->disabledReason,
            'confirmation' => $choice->confirmation,
        ]);
    }

    /**
     * The operation as the browser takes it: a route becomes its address with its query, and the method of the
     * registered route, GET for a page.
     *
     * @param  array<string, string>  $routeValues
     */
    private function operationOf(
        RecordMenuChoice $choice,
        array $routeValues,
    ): MenuRouteData|MenuDialogData|MenuCopyData {
        $operation = $choice->operation;

        if (! $this->isNamedMenuRoute($operation)) {
            return $operation;
        }

        $route = $this->routeNamed($operation->name);

        $values = [
            ...$routeValues,
            ...$operation->routeValues,
        ];

        $url = $this->urls->toRoute($route, $values, false);
        $method = ActionMethod::from($route->methods()[0]);

        return new MenuRouteData($this->urlWithQuery($operation->query, $url), $method);
    }

    /**
     * The route a menu item names; its first method is the one the item sends, GET for a page.
     */
    private function routeNamed(string $name): Route
    {
        return $this->router->getRoutes()->getByName($name)
            ?? throw InvalidMenuDeclaration::routeMissing($name);
    }

    /**
     * Whether the viewer may see the item: both owners are on, and an inbox member
     * sees only the items the menu names for members.
     */
    private function isVisible(RegisteredMenu $menu, RegisteredMenuItem $item): bool
    {
        $isForMember = ! $this->isMember() || in_array($item->key, $menu->memberItems, true);

        return $isForMember
            && $this->owners->isAvailable($item->owner)
            && $this->owners->isAvailable($item->menu->owner);
    }

    private function isMember(): bool
    {
        return $this->actors->authority() instanceof InboxMemberAuthority;
    }

    /**
     * Whether the menu may open on the target for this viewer: its owner is on, it opens on the target's record type,
     * and an inbox member is admitted only to a menu that admits members.
     */
    private function opensFor(RegisteredMenu $menu, RecordMenuTargetData $target): bool
    {
        return $this->owners->isAvailable($menu->owner)
            && $menu->subject?->type === $target->type
            && (! $this->isMember() || $menu->admitsMembers);
    }

    /**
     * The record the menu opens on, read by its owner's resolver for the viewer; a record the viewer may not read is
     * not found.
     *
     * @throws NotFoundHttpException
     */
    private function subjectOf(RegisteredMenu $menu, RecordMenuTargetData $target): MenuRecord
    {
        $resolver = $this->container->make((string) $menu->subject?->resolver, ['target' => $target]);
        $record = $resolver->resolve();

        if ($this->isMenuRecord($record)) {
            return $record;
        }

        throw new NotFoundHttpException();
    }

    /**
     * @param  array<string, string>  $query
     */
    private function urlWithQuery(array $query, string $url): string
    {
        if (! $this->hasMenuFilters($query)) {
            return $url;
        }

        return $url.'?'.http_build_query($query);
    }

    /** @phpstan-assert-if-true RecordMenuChoice $made */
    private function isRecordMenuChoice(mixed $made): bool
    {
        return $made instanceof RecordMenuChoice;
    }

    /** @phpstan-assert-if-true NamedMenuRoute $operation */
    private function isNamedMenuRoute(mixed $operation): bool
    {
        return $operation instanceof NamedMenuRoute;
    }

    /** @phpstan-assert-if-true MenuRecord $record */
    private function isMenuRecord(mixed $record): bool
    {
        return $record instanceof MenuRecord;
    }

    /**
     * @param  array<array-key, mixed>  $query
     *
     * @phpstan-assert-if-true !array{} $query
     */
    private function hasMenuFilters(array $query): bool
    {
        return $query !== [];
    }

    /** @phpstan-assert-if-false !=null $menu */
    private function hasNoOpenMenu(
        RegisteredMenu|null $menu,
        RecordMenuTargetData $target,
    ): bool {
        return $menu === null || ! $this->opensFor($menu, $target);
    }

    /** @phpstan-assert-if-false !=null $choice */
    private function hasNoOpenChoice(RecordMenuChoice|null $choice = null): bool
    {
        return $choice === null || ! $this->isRouteOpen($choice);
    }

    /** @phpstan-assert-if-false !=null $record */
    private function hasIncompleteRecordChoice(
        MenuRecord|null $record,
        MenuItem $declared,
    ): bool {
        return $record === null || $declared->choice === null;
    }

    /** @phpstan-assert-if-false =NamedMenuRoute $choice->operation */
    private function usesDeclaredOperation(RecordMenuChoice $choice): bool
    {
        return ! $choice->operation instanceof NamedMenuRoute || ! $this->isMember();
    }
}
