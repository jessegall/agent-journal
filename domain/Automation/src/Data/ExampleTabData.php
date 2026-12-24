<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Domain\Automation\Enums\ExampleTab;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tab above the examples.
 */
#[TypeScript]
final class ExampleTabData extends JournalData
{
    public function __construct(public readonly ExampleTab $key, public readonly string $label) {}

    /**
     * The tab of each case.
     *
     * @return list<self>
     */
    public static function listed(): array
    {
        return array_map(static fn (ExampleTab $tab): self => new self($tab, $tab->label()), ExampleTab::cases());
    }
}
