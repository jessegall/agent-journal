<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalData;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordTypeRegistry;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Enums\PageActionMethod;
use App\Http\Pages\Contracts\DownloadableRecord;
use BackedEnum;
use Illuminate\Container\Container;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An action a page offers: its label and icon, and what it does, a route it visits or the dialog it opens, with the
 * options behind its caret.
 */
#[TypeScript]
final class PageActionData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Icon|null  $icon
     * @param  string|null  $href
     * @param  string|null  $dialog
     * @param  list<PageActionData>  $options
     * @param  bool  $isDrafted
     * @param  string|null  $optionsLabel
     * @param  list<string>  $only
     * @param  PageActionMethod  $method
     * @param  string|null  $confirm
     * @param  bool  $isDownload
     * @param  bool  $isDangerous
     * @param  string|null  $disabledReason
     */
    public function __construct(
        public readonly string $label,
        public readonly Icon|null $icon,
        public readonly string|null $href,
        public readonly string|null $dialog,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $options,
        public readonly bool $isDrafted,
        public readonly string|null $optionsLabel,
        public readonly array $only,
        public readonly PageActionMethod $method = PageActionMethod::Get,
        public readonly string|null $confirm = null,
        public readonly bool $isDownload = false,
        public readonly bool $isDangerous = false,
        public readonly string|null $disabledReason = null,
    ) {}

    /**
     * The dialog the action opens, or else its address, by which it is found; never its label.
     */
    #[Computed]
    public string|null $key {
        get => $this->dialog ?? $this->href;
    }

    /**
     * An action that saves the file at the address, such as a piece as Markdown.
     */
    public static function download(string $label, string $href): self
    {
        return self::from([
            'label' => $label,
            'icon' => null,
            'href' => $href,
            'dialog' => null,
            'options' => [],
            'isDrafted' => false,
            'optionsLabel' => null,
            'only' => [],
            'isDownload' => true,
        ]);
    }

    /**
     * Saves the record as a file.
     */
    public static function downloadOf(string $label, RootModel&DownloadableRecord $record): self
    {
        $type = Container::getInstance()->make(RecordTypeRegistry::class)->typeOf($record);
        $href = route('records.download', ['type' => $type, 'id' => $record->getKey()]);

        return self::download($label, $href);
    }

    /**
     * An action that visits an address.
     */
    public static function visit(string $label, string $href): self
    {
        return self::from([
            'label' => $label,
            'icon' => null,
            'href' => $href,
            'dialog' => null,
            'options' => [],
            'isDrafted' => false,
            'optionsLabel' => null,
            'only' => [],
        ]);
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
        return clone (self::visit($label, $href), ['method' => PageActionMethod::Post, 'only' => $only]);
    }

    /**
     * An action that opens a dialog by its name.
     */
    public static function dialog(string $label, string $dialog): self
    {
        return self::from([
            'label' => $label,
            'icon' => null,
            'href' => null,
            'dialog' => $dialog,
            'options' => [],
            'isDrafted' => false,
            'optionsLabel' => null,
            'only' => [],
        ]);
    }

    /**
     * The same action with the address of the page that declares its dialog, for a menu that opens it from another page.
     */
    public function onPage(string $href): self
    {
        return clone ($this, ['href' => $href]);
    }

    /**
     * An action that opens a creation dialog by its name, which an agent may draft from a sentence.
     */
    public static function draft(string $label, string $dialog): self
    {
        return clone (self::dialog($label, $dialog), ['isDrafted' => true]);
    }

    /**
     * An action that runs a command on a record, with the values the action fixes.
     *
     * @param  string  $label
     * @param  class-string<Command>  $command
     * @param  string  $recordId
     * @param  array<string, string|int|BackedEnum|array<string, string|int>>  $values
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
        return self::ofCommand(__('core.page_action.delete'), $command, $recordId, ['notice' => $notice])->withConfirm($confirm)->asDangerous();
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
     * The action marked as one that cannot be undone.
     */
    public function asDangerous(): self
    {
        return clone ($this, ['isDangerous' => true]);
    }

    /**
     * The action with the confirmation it asks for before it runs.
     */
    public function withConfirm(string $confirm): self
    {
        return clone ($this, ['confirm' => $confirm]);
    }

    /**
     * The action shown with an icon.
     */
    public function withIcon(Icon $icon): self
    {
        return clone ($this, ['icon' => $icon]);
    }
}
