<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\PageActionAccess;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuReplyData;
use App\Http\Menus\Exceptions\ContextMenuRefused;
use App\Http\Menus\Exceptions\MenuRefused;
use Illuminate\Support\Str;
use Override;

/**
 * Every menu by its key, the core's and those the enabled domains add, with what the domains add to them.
 */
final readonly class ContextMenuRegistry implements Contracts\ContextMenuRegistry
{
    public function __construct(private Journal $journal, private PageActionAccess $access) {}

    /**
     * The menu of the key; none when no menu has it.
     *
     * @param  string  $key
     * @return Option<object>
     */
    public function get(string $key): Option
    {
        $menus = $this->journal->extensions()->withAttribute(ContextMenu::class);
        $keyed = $menus->keyedBy(ContextMenu::class, 'key', ContextMenuRefused::duplicateKey(...));

        return Option::fromArraysValue($keyed, $key)->map(static fn (JournalClass $menu): object => $menu->make());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
     * {@inheritDoc}
     */
    #[Override]
    public function withExtensions(MenuData $menu, MenuRequest $request): MenuData
    {
        $added = $menu;

        foreach ($this->extensionsTo($menu->key) as $extension) {
            $added = $extension->addTo($added, $request);
        }

        return $this->access->limit($added, $request->actor);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function replyTo(string $opening, string $mark, Actor $actor): MenuReplyData
    {
        $request = self::requestOf($mark, $actor);

        foreach ($this->menuFor($request) as $menu) {
            return MenuReplyData::ready($opening, $request->key, $request->subject, $menu);
        }

        return MenuReplyData::unavailable($opening, $request->key, $request->subject);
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
     * What is added to menus of the key: what the enabled domains add, then what the journal itself does.
     *
     * @param  string  $key
     * @return list<MenuExtension>
     */
    private function extensionsTo(string $key): array
    {
        $all = $this->journal->extensions()->implementing(MenuExtension::class);
        $ofDomains = $all->ownedBy($this->journal->domains()->names());
        $ofJournal = $all->ownedBy([JournalClass::ENGINE]);

        $extensions = ClassSelection::joined($ofDomains, $ofJournal)->groupedBy(ExtendsMenu::class, 'menuKey');

        return Option::fromArraysValue($extensions, $key)
            ->map(static fn (ClassSelection $group): array => $group->make())
            ->getOrElse([]);
    }
}
