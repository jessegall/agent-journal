<?php

declare(strict_types=1);

namespace App\Http\Screens\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A child page as a tab of its parent: its name, its icon and the address that opens it.
 */
#[TypeScript]
final class ChildScreenTabData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Icon $icon,
        public readonly string $href,
    ) {}

    /**
     * The tab of a child page, for its parent's route values.
     *
     * @param  class-string  $page
     * @param  array<string, string>  $parameters
     * @return self
     */
    public static function ofPage(string $page, array $parameters): self
    {
        $tab = ChildScreen::of($page);

        return new self($tab->key, $tab->label(), $tab->icon, route($tab->route, $parameters));
    }

    /**
     * The same tab under the name of the record it shows.
     */
    public function named(string $label): self
    {
        return clone ($this, ['label' => $label]);
    }
}
