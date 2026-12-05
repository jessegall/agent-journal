<?php

declare(strict_types=1);

namespace App\Http\Navigation\Support;

use App\Access\Dtos\InboxMemberAuthority;
use App\Actors\Contracts\CurrentActor;
use App\Http\Navigation\Contracts\MenuRecord;
use App\Http\Navigation\Contracts\RecordMenus as RecordMenusContract;
use App\Http\Navigation\Declarations\NamedMenuRoute;
use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Http\Navigation\Layout\Data\LayoutMenuData;
use App\Http\Navigation\Layout\Data\LayoutMenuGroupData;
use App\Http\Navigation\Layout\Data\LayoutMenuItemData;
use App\Http\Navigation\Layout\Data\MenuCopyData;
use App\Http\Navigation\Layout\Data\MenuDialogData;
use App\Http\Navigation\Layout\Data\MenuRouteData;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Http\Navigation\VisibilityCheckRunner;
use App\Inboxes\Contracts\InboxMemberRoutes;
use App\Settings\Enums\ActionMethod;
use App\Support\ClientDeclarations;
use App\Support\Declarations\Exceptions\InvalidMenuDeclaration;
use App\Support\Declarations\RegisteredMenu;
use App\Support\Declarations\RegisteredMenuItem;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Builds a menu for the actor of this request: the items of every installed domain whose domain and target are on and
 * whose checks allow the actor, each bound to the record given, in groups ordered by their lowest position then key,
 * and items by position then full key, so install order never shows; a group left with no item is dropped.
 */
final readonly class RecordMenus implements RecordMenusContract
{
    public function __construct(
        private ClientDeclarations $declarations,
        private VisibilityCheckRunner $visibility,
        private ClientOwnerAvailability $owners,
        private UrlGenerator $urls,
        private Router $router,
        private CurrentActor $actors,
        private Container $container,
        private InboxMemberRoutes $memberRoutes,
    ) {}

    public function onRecord(string $menuKey, string $record): LayoutMenuData
    {
        $menu = $this->declarations->menu($menuKey);

        return $this->menuOf($menu, [(string) $menu->recordParameter => $record], null);
    }

    public function forViewer(RecordMenuTargetData $target): LayoutMenuData
    {
        $menu = $this->declarations->findRecordMenu($target->key);

        if ($menu === null || ! $this->opensFor($menu, $target)) {
            throw new NotFoundHttpException();
        }

        $record = $this->subjectOf($menu, $target);

        return $this->menuOf($menu, [(string) $menu->recordParameter => $record->routeValue()], $record);
    }

    public function general(string $menuKey): LayoutMenuData
    {
        return $this->menuOf($this->declarations->menu($menuKey), [], null);
    }

    /**
     * The menu of the items its owners chose to show, grouped; a group with none left out, groups by their first
     * item's position, items by position then key.
     *
     * @param  array<string, string>  $routeValues
     */
    private function menuOf(RegisteredMenu $menu, array $routeValues, MenuRecord|null $record): LayoutMenuData
    {
        $grouped = [];

        foreach ($this->declarations->menuItems($menu->key) as $item) {
            foreach ($this->chosen($menu, $item, $record) as $chosen) {
                $grouped[$item->menuItem->group][] = $chosen;
            }
        }

        $grouped = array_map(fn (array $items) => self::inOrder($items), $grouped);
        $itemsByGroup = $grouped;

        uksort($grouped, fn (int|string $one, int|string $other) => [
            $itemsByGroup[$one][0]->item->menuItem->position,
            (string) $one,
        ] <=> [
            $itemsByGroup[$other][0]->item->menuItem->position,
            (string) $other,
        ]);

        $groupKeys = array_keys($grouped);

        $groups = array_map(
            fn (int|string $group) => $this->groupData($group, $grouped[$group], $routeValues),
            $groupKeys,
        );

        return LayoutMenuData::build()
            ->key($menu->key)
            ->label($menu->label)
            ->groups($groups)
            ->finish();
    }

    /**
     * The item with its choice, when the viewer may see it and its owner chose to show it on the record.
     *
     * @return list<ChosenMenuItem>
     */
    private function chosen(RegisteredMenu $menu, RegisteredMenuItem $item, MenuRecord|null $record): array
    {
        if (! $this->isVisible($menu, $item)) {
            return [];
        }

        $choice = $this->choiceOf($item, $record);

        if ($choice === null || ! $this->isRouteOpen($choice)) {
            return [];
        }

        return [new ChosenMenuItem($item, $choice)];
    }

    /**
     * What the item does: its declared route, or the choice its resolver makes from the record, none when it refuses
     * or no record was read.
     */
    private function choiceOf(RegisteredMenuItem $item, MenuRecord|null $record): RecordMenuChoice|null
    {
        $declared = $item->menuItem;

        if ($declared->route !== null) {
            return new RecordMenuChoice(new NamedMenuRoute($declared->route, routeValues: $declared->routeValues));
        }

        if ($record === null || $declared->choice === null) {
            return null;
        }

        $made = $this->container->make($declared->choice, ['subject' => $record])->resolve();

        if ($made instanceof RecordMenuChoice) {
            return $made;
        }

        return null;
    }

    /**
     * Whether an inbox member may use the route the choice opens or sends; the owner may use every route.
     */
    private function isRouteOpen(RecordMenuChoice $choice): bool
    {
        if (! $choice->operation instanceof NamedMenuRoute || ! $this->isMember()) {
            return true;
        }

        return $this->memberRoutes->admits($choice->operation->name);
    }

    /**
     * @param  list<ChosenMenuItem>  $items
     * @param  array<string, string>  $routeValues
     */
    private function groupData(int|string $group, array $items, array $routeValues): LayoutMenuGroupData
    {
        $itemData = array_map(fn (ChosenMenuItem $item) => $this->itemData($item, $routeValues), $items);

        return LayoutMenuGroupData::build()->key((string) $group)->items($itemData)->finish();
    }

    /**
     * The items of one group by their position, then their key.
     *
     * @param  list<ChosenMenuItem>  $items
     * @return list<ChosenMenuItem>
     */
    private static function inOrder(array $items): array
    {
        usort($items, fn (ChosenMenuItem $one, ChosenMenuItem $other) => [
            $one->item->menuItem->position,
            $one->item->key,
        ] <=> [
            $other->item->menuItem->position,
            $other->item->key,
        ]);

        return $items;
    }

    /**
     * @param  array<string, string>  $routeValues
     */
    private function itemData(ChosenMenuItem $chosen, array $routeValues): LayoutMenuItemData
    {
        $choice = $chosen->choice;

        return LayoutMenuItemData::build()
            ->key($chosen->item->key)
            ->label($chosen->item->menuItem->label)
            ->operation($this->operationOf($choice, $routeValues))
            ->icon($chosen->item->menuItem->icon)
            ->disabledReason($choice->disabledReason)
            ->confirmation($choice->confirmation)
            ->finish();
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

        if (! $operation instanceof NamedMenuRoute) {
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
     * Whether the viewer may see the item: both owners are on, it passes its visibility checks, and an inbox member
     * sees only the items the menu names for members.
     */
    private function isVisible(RegisteredMenu $menu, RegisteredMenuItem $item): bool
    {
        $isForMember = ! $this->isMember() || in_array($item->key, $menu->memberItems, true);

        return $isForMember
            && $this->owners->isAvailable($item->owner)
            && $this->owners->isAvailable($item->menu->owner)
            && $this->visibility->allow($item->visibilityChecks());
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

        if ($record instanceof MenuRecord) {
            return $record;
        }

        throw new NotFoundHttpException();
    }

    /**
     * @param  array<string, string>  $query
     */
    private function urlWithQuery(array $query, string $url): string
    {
        if ($query === []) {
            return $url;
        }

        return $url.'?'.http_build_query($query);
    }
}
