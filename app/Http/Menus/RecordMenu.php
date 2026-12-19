<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Pages\Contracts\ActionableRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The menu of one record: its leading actions, the others, and its delete last, with the forms they open.
 */
final readonly class RecordMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'record';

    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $record = RecordReference::findInText($request->subject)->flatMap($this->records->findRecord(...));

        return $record->map(self::ofRecord(...));
    }

    /**
     * The menu of the record; an empty one for a record without actions.
     */
    public static function ofRecord(Model $record): MenuData
    {
        $subject = self::subjectOf($record);

        if (! $record instanceof ActionableRecord) {
            return MenuData::forSubject(self::KEY, $subject, []);
        }

        $actions = $record->recordActions();

        return MenuData::forSubject(self::KEY, $subject, [
            MenuGroupData::ofActions('primary', $actions->primaryActions),
            MenuGroupData::ofActions('related', $actions->actions),
            MenuGroupData::ofDelete($actions->delete),
        ], $actions->forms);
    }

    /**
     * The record's menu; none for a record without actions.
     *
     * @param  object  $record
     * @return Option<MenuReferenceData>
     */
    public static function referenceOf(object $record): Option
    {
        if (! $record instanceof ActionableRecord || ! $record instanceof Model) {
            return new None();
        }

        return new Some(MenuReferenceData::to(self::class, self::subjectOf($record)));
    }

    /**
     * The menu of the record.
     */
    public static function referenceTo(RecordReference $record): MenuReferenceData
    {
        return MenuReferenceData::to(self::class, $record->toText());
    }

    /**
     * The record as text, such as document:42.
     */
    private static function subjectOf(Model $record): string
    {
        if ($record instanceof RootModel) {
            return RecordReference::of($record)->toText();
        }

        return (string) $record->getKey();
    }
}
