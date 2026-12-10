<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Declarations;

use App\Deprecated\Http\Navigation\Contracts\MenuRecord;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Http\Navigation\Declarations\MenuSubject;

/**
 * A menu a domain owns and exports, keyed within that domain, which items of any domain may join by its full key: a
 * record's menu names the route parameter its record fills, so every item binds to the record it is opened on.
 *
 * @deprecated
 */
final readonly class Menu
{
    /**
     * @param  string|null  $recordParameter  the route parameter the record fills, or null for a menu of no record
     * @param  MenuSubject|null  $subject  what the menu opens on, for a menu any surface can open on its record
     * @param  bool  $admitsMembers  whether an inbox member, not only the owner, may open it
     * @param  list<string>  $memberItems  the full keys of the items an admitted member is shown
     */
    private function __construct(
        public string $key,
        public string $label,
        public string|null $recordParameter,
        public MenuSubject|null $subject = null,
        public bool $admitsMembers = false,
        public array $memberItems = [],
    ) {}

    /**
     * A menu opened on one record, such as a document's actions, whose items take its number as the parameter named.
     */
    public static function record(string $key, string $label, string $parameter): self
    {
        return new self($key, $label, $parameter);
    }

    /**
     * The menu opened on a record of the type, whose owner reads the record as the exported subject class through the
     * resolver, for every contributed item.
     *
     * @param  class-string  $class
     * @param  class-string<Resolver<MenuRecord>>  $resolver
     */
    public function forSubject(string $type, string $class, string $resolver): self
    {
        return clone ($this, ['subject' => new MenuSubject($type, $class, $resolver)]);
    }

    /**
     * The menu opens for inbox members too, who see only the items the owner names with allowMemberItems().
     */
    public function admitInboxMembers(): self
    {
        return clone ($this, ['admitsMembers' => true]);
    }

    /**
     * @param  list<string>  $items  full item keys, such as documents.edit
     */
    public function allowMemberItems(array $items): self
    {
        return clone ($this, ['memberItems' => $items]);
    }

    /**
     * A menu of no particular record, whose items take no route values.
     */
    public static function general(string $key, string $label): self
    {
        return new self($key, $label, null);
    }
}
