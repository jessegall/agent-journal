<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Bus\Command;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Enums\PageActionMethod;
use App\Http\Pages\Contracts\DownloadableRecord;
use BackedEnum;
use Closure;
use Illuminate\Support\Uri;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An action a page offers: its label and icon, and what it does, a route it visits or the dialog it opens, with the
 * options behind its caret.
 */
#[TypeScript]
final class PageActionData extends JournalData
{
    /**
     * The dialog the action opens, or else its address, by which it is found; never its label.
     *
     * @var Option<string>
     */
    #[Computed]
    public Option $key {
        get => $this->dialog->map(static fn (DialogReferenceData $dialog): string => $dialog->key)->orElse($this->href);
    }

    /**
     * @param  string  $label
     * @param  Option<Icon|ExtensionIcon>  $icon
     * @param  Option<string>  $href
     * @param  Option<DialogReferenceData>  $dialog
     * @param  list<PageActionData>  $options
     * @param  bool  $isDrafted
     * @param  Option<string>  $optionsLabel
     * @param  list<string>  $only
     * @param  Option<string>  $confirm
     * @param  bool  $isDownload
     * @param  bool  $isDangerous
     * @param  Option<string>  $disabledReason
     * @param  string|Optional  $confirmLine
     * @param  string|Optional  $confirmLabel  the words of the button that confirms, when they differ from the action's
     * @param  PageActionMethod  $method
     * @param  Option<AddedItemData>  $adds  what the action adds to a list of the page, shown there while it is asked
     * @param  list<string>|Optional  $removes  what the action takes off the page, at once and for good unless it fails
     * @param  bool  $opensOwnPage  whether the address opens as a page of its own, also one that opens over a page
     * @param  bool  $isIconWhenNarrow  whether a button in a narrow header shows only the icon
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $icon,
        public readonly Option $href,
        #[WithCast(OptionCast::class, DialogReferenceData::class)]
        public readonly Option $dialog,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $options,
        public readonly bool $isDrafted,
        public readonly Option $optionsLabel,
        public readonly array $only,
        public readonly Option $confirm,
        public readonly bool $isDownload,
        public readonly bool $isDangerous,
        public readonly Option $disabledReason,
        public readonly string|Optional $confirmLine,
        public readonly PageActionMethod $method = PageActionMethod::Get,
        #[WithCast(OptionCast::class, AddedItemData::class)]
        public readonly Option $adds = new None(),
        public readonly string|Optional $confirmLabel = new Optional(),
        public readonly array|Optional $removes = new Optional(),
        public readonly bool $opensOwnPage = false,
        public readonly bool $isIconWhenNarrow = false,
    ) {}

    /**
     * An action that saves the file at the address, such as a piece as Markdown.
     */
    public static function download(string $label, string $href): self
    {
        return self::from([
            'label' => $label,
            'href' => $href,
            'isDownload' => true,
        ]);
    }

    /**
     * Saves the record as a file.
     */
    public static function downloadOf(string $label, RootModel&DownloadableRecord $record): self
    {
        $reference = RecordReference::to($record::class, $record->getKey());

        $href = route('records.download', [
            'type' => $reference->type,
            'id' => $reference->id,
        ]);

        return self::download($label, $href);
    }

    /**
     * An action that visits an address.
     */
    public static function visit(string $label, string $href): self
    {
        return self::from([
            'label' => $label,
            'href' => $href,
        ]);
    }

    /**
     * An action that opens the page of its own at an address whose pages otherwise open over the open one.
     */
    public static function ownPage(string $label, string $href): self
    {
        return clone (self::visit($label, $href), ['opensOwnPage' => true]);
    }

    /**
     * An action that posts to an address and reads the named props again.
     *
     * @param  string  $label
     * @param  string  $href
     * @param  list<string>  $only
     * @return self
     */
    public static function post(string $label, string $href, array $only = []): self
    {
        return clone (self::visit($label, $href), [
            'method' => PageActionMethod::Post,
            'only' => $only,
        ]);
    }

    /**
     * What sending the form does.
     */
    public static function ofForm(CreationFormData $form): self
    {
        return self::post($form->submit, $form->url);
    }

    /**
     * The action under another name, where the words around it say what it is about.
     */
    public function named(string $label): self
    {
        return clone ($this, ['label' => $label]);
    }

    /**
     * The same action that cannot be chosen now, with the reason beside it.
     */
    public function withDisabledReason(string $reason): self
    {
        return clone ($this, ['disabledReason' => new Some($reason)]);
    }

    /**
     * Whether the check of what the action reaches allows it: its dialog, the address it sends to, or the one it visits.
     *
     * @param  Closure(DialogReferenceData): bool  $mayOpen
     * @param  Closure(string): bool  $maySend
     * @param  Closure(string): bool  $mayVisit
     * @return bool
     */
    public function isAllowedBy(Closure $mayOpen, Closure $maySend, Closure $mayVisit): bool
    {
        foreach ($this->dialog as $dialog) {
            return $mayOpen($dialog);
        }

        foreach ($this->href as $href) {
            if ($this->method->isNot(PageActionMethod::Get)) {
                return $maySend($href);
            }

            return $mayVisit($href);
        }

        return true;
    }

    /**
     * An action that opens the dialog.
     */
    public static function dialog(string $label, DialogReferenceData $dialog): self
    {
        return self::from([
            'label' => $label,
            'dialog' => $dialog,
        ]);
    }

    /**
     * An action that opens a creation dialog, which an agent may draft from a sentence.
     */
    public static function draft(string $label, DialogReferenceData $dialog): self
    {
        return clone (self::dialog($label, $dialog), ['isDrafted' => true]);
    }

    /**
     * An action that runs a command on a record, with the values the action fixes.
     *
     * @param  string  $label
     * @param  class-string<Command>  $command
     * @param  string  $recordId
     * @param  array<string, string|int|bool|BackedEnum|array<string, string|int>|list<string>>  $values
     * @return self
     */
    public static function ofCommand(string $label, string $command, string $recordId, array $values = []): self
    {
        return self::post($label, ReaderActionAddress::of($command, $recordId, $values));
    }

    /**
     * An action that deletes a record through the command once it is confirmed, and shows the notice.
     *
     * @param  class-string<Command>  $command
     * @param  string  $recordId
     * @param  string  $confirm
     * @param  string  $notice
     * @return self
     */
    public static function deleteThrough(string $command, string $recordId, string $confirm, string $notice): self
    {
        return self::ofCommand(__('core.frontend.words.delete'), $command, $recordId, ['notice' => $notice])
            ->withConfirm($confirm)
            ->asDangerous()
            ->removing($recordId);
    }

    /**
     * The action that reads only the named props again once it has run.
     *
     * @param  list<string>  $only
     * @return self
     */
    public function reading(array $only): self
    {
        return clone ($this, ['only' => $only]);
    }

    /**
     * The same action, leaving the user on the page they are on where it would open the page of its record.
     */
    public function staying(): self
    {
        $href = $this->href->map(
            static fn (string $href): string => (string) Uri::of($href)->withQuery(ReaderActionAddress::STAYING),
        );

        return clone ($this, ['href' => $href]);
    }

    /**
     * The action marked as one that deletes, stops or loses something.
     */
    public function asDangerous(): self
    {
        return clone ($this, ['isDangerous' => true]);
    }

    /**
     * The action with the confirmation it shows before it runs.
     */
    public function withConfirm(string $confirm): self
    {
        return clone ($this, ['confirm' => new Some($confirm)]);
    }

    /**
     * The action with the line its confirmation shows below its title, such as what is lost.
     */
    public function withConfirmLine(string $line): self
    {
        return clone ($this, ['confirmLine' => $line]);
    }

    /**
     * The action with other words on the button that confirms it, where its own say what it is about.
     */
    public function withConfirmLabel(string $label): self
    {
        return clone ($this, ['confirmLabel' => $label]);
    }

    /**
     * The action shown with an icon.
     */
    public function withIcon(Icon|ExtensionIcon $icon): self
    {
        return clone ($this, ['icon' => new Some($icon)]);
    }

    /**
     * The action whose button shows only its icon where the header has little room.
     */
    public function iconWhenNarrow(): self
    {
        return clone ($this, ['isIconWhenNarrow' => true]);
    }

    /**
     * The action, adding an item with the words to the list of the page with the key, shown there while the action
     * runs.
     */
    public function adding(string $list, string $text): self
    {
        return clone ($this, ['adds' => new Some(AddedItemData::from([
            'list' => $list,
            'text' => $text,
        ]))]);
    }

    /**
     * The action, taking entries off the page, such as the record it deletes: each by a name no later entry gets.
     */
    public function removing(string ...$things): self
    {
        return clone ($this, ['removes' => array_values($things)]);
    }
}
