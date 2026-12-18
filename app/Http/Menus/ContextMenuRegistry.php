<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\ContextMenuProvider;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuReplyData;
use App\Http\Menus\Exceptions\ContextMenuRefused;
use App\Http\Menus\Exceptions\MenuRefused;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Str;

/**
 * Every menu by its key, the core's and those the enabled domains add, with what the domains add to them.
 */
final readonly class ContextMenuRegistry
{
    /**
     * The core menus.
     */
    private const array CORE_MENUS = [
        RecordMenu::class,
        SetupMenu::class,
        PageMenu::class,
        PanelMenu::class,
        CodeBlockMenu::class,
        TextMenu::class,
    ];

    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The menu of the key; none when no menu has it.
     *
     * @param  string  $key
     * @return Option<ContextMenu>
     */
    public function get(string $key): Option
    {
        $classes = $this->classesByKey();

        return Option::fromValue($classes[$key] ?? null)->map($this->container->make(?));
    }

    /**
     * The menu the request opens; none for an unknown key, a menu that comes with its page, or a subject the actor may not
     * open.
     *
     * @param  MenuRequest  $request
     * @return Option<MenuData>
     */
    public function open(MenuRequest $request): Option
    {
        foreach ($this->get($request->key) as $menu) {
            if ($menu instanceof LazyMenu) {
                return $menu->open($request)->map($this->withExtensions(?, $request));
            }
        }

        return None::create();
    }

    /**
     * The menu with what the enabled domains add to menus of its key, each once.
     */
    public function withExtensions(MenuData $menu, MenuRequest $request): MenuData
    {
        $added = $menu;

        foreach ($this->extensionsTo($menu->key) as $extension) {
            $added = $extension->addTo($added, $request);
        }

        return $added;
    }

    /**
     * The answer to one opening of the menu a mark names, such as record/document:42; a mark without a key and a subject is
     * unavailable.
     */
    public function replyTo(string $opening, string $mark, Actor $actor): MenuReplyData
    {
        $request = self::requestOf($mark, $actor);

        foreach ($this->menuFor($request) as $menu) {
            return MenuReplyData::ready($opening, $request->key, $request->subject, $menu);
        }

        return MenuReplyData::unavailable($opening, $request->key, $request->subject);
    }

    /**
     * The class of every menu by its key; two menus of one key are refused, naming both.
     *
     * @return array<string, class-string<ContextMenu>>
     */
    private function classesByKey(): array
    {
        $provided = $this->domains->classesOf(ContextMenuProvider::class, static fn (ContextMenuProvider $domain): array => $domain->contextMenus());
        $classes = [];

        foreach ([
            ...self::CORE_MENUS,
            ...$provided,
        ] as $class) {
            $key = $class::key();

            if (isset($classes[$key])) {
                throw ContextMenuRefused::duplicateKey($key, $classes[$key], $class);
            }

            $classes[$key] = $class;
        }

        return $classes;
    }

    /**
     * The request a mark makes: its key before the first slash, its subject after it, decoded once.
     *
     * @param  string  $mark
     * @param  Actor  $actor
     * @return MenuRequest
     *
     * @throws MenuRefused for a mark without a slash
     */
    private static function requestOf(string $mark, Actor $actor): MenuRequest
    {
        $key = Str::before($mark, '/');
        $subject = self::subjectOf($mark);

        return MenuRequest::of($key, $subject, $actor);
    }

    /**
     * The menu the request opens; none for a request without a key or a subject.
     *
     * @param  MenuRequest  $request
     * @return Option<MenuData>
     */
    private function menuFor(MenuRequest $request): Option
    {
        $isIncomplete = Option::fromValue($request->key)->isEmpty() || Option::fromValue($request->subject)->isEmpty();

        if ($isIncomplete) {
            return None::create();
        }

        return $this->open($request);
    }

    /**
     * The subject of a mark after its first slash, decoded once; a mark without a slash is refused.
     *
     * @param  string  $mark
     * @return string
     *
     * @throws MenuRefused
     */
    private static function subjectOf(string $mark): string
    {
        if (! str_contains($mark, '/')) {
            throw MenuRefused::withoutSubject($mark);
        }

        return rawurldecode(Str::after($mark, '/'));
    }

    /**
     * What the enabled domains add to menus of the key.
     *
     * @param  string  $key
     * @return list<MenuExtension>
     */
    private function extensionsTo(string $key): array
    {
        $classes = $this->domains->classesOf(
            MenuExtensionProvider::class,
            static fn (MenuExtensionProvider $domain): array => $domain->menuExtensions(),
        );

        $matching = array_filter($classes, static fn (string $class): bool => $class::menuKey() === $key);

        return array_values(array_map($this->container->make(?), $matching));
    }
}
