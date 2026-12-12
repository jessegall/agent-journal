<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\Icon;
use App\Http\Enums\PageActionMethod;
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
     * @param  list<PageActionData>  $options
     * @param  list<string>  $only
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
    ) {}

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
     * An action that deletes the record at the address once its question is confirmed.
     */
    public static function delete(string $label, string $href, string $confirm): self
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
            'method' => PageActionMethod::Delete,
        ])->withConfirm($confirm);
    }

    /**
     * The action with the question confirmed before it runs.
     */
    public function withConfirm(string $confirm): self
    {
        return clone ($this, ['confirm' => $confirm]);
    }
}
