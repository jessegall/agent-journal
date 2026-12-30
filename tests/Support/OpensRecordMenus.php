<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Testing\Fluent\AssertableJson;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

/**
 * Opens the menu of the record on a page as the browser does: by its reference, once somebody asks for it.
 */
trait OpensRecordMenus
{
    /**
     * A check for the reference of a menu on a page, which opens it and checks what it holds.
     *
     * @param  Closure(AssertableJson): AssertableJson  $check
     * @return Closure(string): bool
     */
    protected function opensMenu(Closure $check): Closure
    {
        return function (string $mark) use ($check): bool {
            $check(AssertableJson::fromArray($this->menuAt($mark)))->etc();

            return true;
        };
    }

    /**
     * The menu of the record on the page.
     *
     * @param  TestResponse<*>  $page
     * @param  string  $record  the name of the value that holds the record
     * @return array<string, mixed>
     */
    protected function menuOn(TestResponse $page, string $record = 'reader'): array
    {
        $mark = Arr::get($page->inertiaProps(), "{$record}.contextMenu.mark");

        return $this->menuAt($mark);
    }

    /**
     * The menu the reference opens, on the page that was read last.
     *
     * @param  string  $mark
     * @return array<string, mixed>
     */
    private function menuAt(string $mark): array
    {
        $menu = [];

        $asked = http_build_query([
            'menuTarget' => $mark,
            'menuOpening' => 'first',
        ]);

        $this->get("{$this->app->make('request')->url()}?{$asked}")->assertInertia(
            // An arrow function would fill in a copy of the menu.
            static function (AssertableInertia $page) use (&$menu): void {
                $page->reloadOnly('menuReply', static function (AssertableInertia $reload) use (&$menu): void {
                    $menu = $reload->toArray()['props']['menuReply']['menu'];

                    $reload->etc();
                });
            },
        );

        return $menu;
    }
}
