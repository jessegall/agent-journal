<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\HandOverRecordDialog;
use App\Http\Dialogs\HandOverRecordsOfDialog;
use App\Http\Dialogs\ShareRecordDialog;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use Override;

/**
 * Adds Share… to the menu of a record that belongs to somebody, and Hand over… when it can go to another.
 */
#[ExtendsMenu(RecordMenu::KEY)]
#[Dialog(ShareRecordDialog::class, HandOverRecordDialog::class, HandOverRecordsOfDialog::class)]
final readonly class RecordShareMenuExtension implements MenuExtension
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        return RecordReference::findInText($request->subject)
            ->map($this->actionsFor(...))
            ->filterNot(static fn (array $actions): bool => $actions === [])
            ->map(static fn (array $actions): MenuData => $menu->withGroup(MenuGroupData::ofActions('share', $actions)))
            ->getOrElse($menu);
    }

    /**
     * What a user can do about whose the record is; nothing for a type whose records belong to nobody.
     *
     * @param  RecordReference  $record
     * @return list<PageActionData>
     */
    public function actionsFor(RecordReference $record): array
    {
        return $this->records->findClassOf($record->type)
            ->filter(static fn (string $class): bool => Reflector::of($class)->hasAttribute(ListedByOwner::class))
            ->map(static fn (string $class): array => [
                self::share($record),
                ...Option::when(Reflector::matchesType($class, TransferableRecord::class), self::handOver($record)),
            ])
            ->getOrElse([]);
    }

    /**
     * The action that opens with whom the record is shared.
     */
    public static function share(RecordReference $record): PageActionData
    {
        $dialog = DialogReferenceData::forRecord(ShareRecordDialog::class, $record->toText());

        return PageActionData::dialog(__('core.receivers.share.label'), $dialog)->withIcon(Icon::Invite);
    }

    /**
     * The action that opens who the record can go to.
     */
    public static function handOver(RecordReference $record): PageActionData
    {
        $dialog = DialogReferenceData::forRecord(HandOverRecordDialog::class, $record->toText());

        return PageActionData::dialog(__('core.receivers.hand_over.label'), $dialog)->withIcon(Icon::Continue);
    }

    /**
     * The action that opens who can get every record of the type a deleted agent left.
     */
    public static function handOverAll(string $type, string $ownerId, int $count): PageActionData
    {
        $left = new RecordReference($type, $ownerId)->toText();

        return PageActionData::dialog(
            __('core.receivers.hand_over.all', ['count' => $count]),
            DialogReferenceData::forRecord(HandOverRecordsOfDialog::class, $left),
        );
    }
}
