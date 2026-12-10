<?php

declare(strict_types=1);

namespace App\Support\Declarations;

use App\Http\Navigation\Contracts\MenuRecord;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Menu;
use App\Http\Navigation\Declarations\MenuSubject;
use App\Support\Resolver\Contracts\Resolver;

/**
 * A checked menu of an installed domain: its full key, its label and the route parameter its record fills.
 *
 * @deprecated
 */
final readonly class RegisteredMenu
{
    /**
     * @param  list<string>  $memberItems
     */
    private function __construct(
        public DomainClient $owner,
        public string $key,
        public string $label,
        public string|null $recordParameter,
        public MenuSubject|null $subject,
        public bool $admitsMembers,
        public array $memberItems,
    ) {}

    public static function of(DomainClient $owner, Menu $menu): self
    {
        $key = $owner->fullKey('menu', $menu->key);

        if ($menu->subject !== null) {
            $owner->assertImplements($key, $menu->subject->subjectClass, MenuRecord::class);
            $owner->assertImplements($key, $menu->subject->resolver, Resolver::class);
        }

        return new self(
            $owner,
            $key,
            $menu->label,
            $menu->recordParameter,
            $menu->subject,
            $menu->admitsMembers,
            $menu->memberItems,
        );
    }

    /**
     * The route parameters an item of this menu must take: the record's, or none.
     *
     * @return list<string>
     */
    public function parameters(): array
    {
        if ($this->recordParameter === null) {
            return [];
        }

        return [$this->recordParameter];
    }
}
