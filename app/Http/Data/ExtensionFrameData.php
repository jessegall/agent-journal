<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every state of the page of one extension shows: what it is, where it comes from and its details.
 */
#[TypeScript]
final class ExtensionFrameData extends JournalData
{
    /**
     * @param  string  $backLabel
     * @param  string  $backHref
     * @param  string  $name
     * @param  Icon|ExtensionIcon  $icon
     * @param  Option<string>  $line  what it says it does, in one line
     * @param  string  $repository  its owner and name
     * @param  string  $repositoryHref
     * @param  bool  $isAtGithub
     * @param  string  $detailsTitle
     * @param  list<ExtensionFactData>  $details
     * @param  Option<string>  $version
     * @param  Option<string>  $fitText
     * @param  bool  $isFitting
     */
    public function __construct(
        public readonly string $backLabel,
        public readonly string $backHref,
        public readonly string $name,
        public readonly Icon|ExtensionIcon $icon,
        public readonly Option $line,
        public readonly string $repository,
        public readonly string $repositoryHref,
        public readonly bool $isAtGithub,
        public readonly string $detailsTitle,
        #[DataCollectionOf(ExtensionFactData::class)]
        public readonly array $details,
        public readonly Option $version = new None(),
        public readonly Option $fitText = new None(),
        public readonly bool $isFitting = true,
    ) {}
}
