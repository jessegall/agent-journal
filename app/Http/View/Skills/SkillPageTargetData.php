<?php

declare(strict_types=1);

namespace App\Http\View\Skills;

use App\Http\Pages\ReaderPage\ReaderPage;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The skill read beside the list: its front matter and body as agents get them, and what each profile gets of it.
 *
 * @deprecated
 */
#[TypeScript]
final class SkillPageTargetData extends Data
{
    public ReaderPage $reader;

    /**
     * @param  list<SkillProfileAccess>  $profiles
     */
    public function __construct(
        public readonly SkillItem $skill,
        public readonly string $frontMatter,
        public readonly string $bodyHtml,
        #[DataCollectionOf(SkillProfileAccess::class)]
        public readonly array $profiles,
    ) {
        $this->reader = ReaderPage::forRecord($this->skill->key, $this->skill->description);
    }
}
