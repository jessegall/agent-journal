<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\Contracts\PageDialog;

/**
 * Every dialog a page, a layout, a record or an extension names with its Dialog attribute, by its key.
 */
final readonly class DialogRegistry
{
    public function __construct(private Journal $journal) {}

    /**
     * The dialog with the key; not found when no page and no record names it.
     *
     * @param  string  $key
     * @return class-string<PageDialog>
     */
    public function findOrFail(string $key): string
    {
        $dialog = array_find(
            $this->dialogs(),
            static fn (string $named): bool => DialogReferenceData::to($named)->key === $key,
        );

        return $dialog ?? abort(404);
    }

    /**
     * The dialogs that are named somewhere.
     *
     * @return list<class-string<PageDialog>>
     */
    private function dialogs(): array
    {
        $classes = [
            ...$this->journal->pages()->names(),
            ...$this->journal->models()->names(),
            ...$this->journal->extensions()->names(),
        ];

        return array_values(array_unique(array_merge(...array_map(self::dialogsOf(...), $classes))));
    }

    /**
     * The dialogs the class and the classes it extends name.
     *
     * @param  class-string  $class
     * @return list<class-string<PageDialog>>
     */
    private static function dialogsOf(string $class): array
    {
        $named = array_column(Reflector::of($class)->inheritedAttributes(Dialog::class), 'dialogs');

        return array_merge(...$named);
    }
}
