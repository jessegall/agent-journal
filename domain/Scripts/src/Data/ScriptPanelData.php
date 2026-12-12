<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One panel beside the script editor: its tab and the address that opens it.
 */
#[TypeScript]
final class ScriptPanelData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
    ) {}

    /**
     * A panel page's tab and its address for the script.
     *
     * @param  class-string<ScriptPanelPageLayout>  $page
     * @return self
     */
    public static function ofPage(string $page, string $scriptId): self
    {
        $href = route($page::route(), ['script' => $scriptId]);

        return new self($page::key(), $page::label(), $href);
    }
}
