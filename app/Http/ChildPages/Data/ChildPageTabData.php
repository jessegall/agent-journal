<?php

declare(strict_types=1);

namespace App\Http\ChildPages\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\ChildPages\Contracts\ChildPage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A child page as a tab of its parent: its name, its icon and the address that opens it.
 */
#[TypeScript]
final class ChildPageTabData extends JournalData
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
     * @param  class-string<ChildPage>  $page
     * @param  array<string, string>  $parameters
     * @return self
     */
    public static function ofPage(string $page, array $parameters): self
    {
        return new self($page::key(), $page::label(), $page::icon(), route($page::route(), $parameters));
    }
}
