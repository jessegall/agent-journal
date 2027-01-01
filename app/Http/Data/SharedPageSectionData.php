<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the share dialog says about the public link of a record with a page of its own.
 */
#[TypeScript]
final class SharedPageSectionData extends JournalData
{
    /**
     * @param  string  $type
     * @param  string  $id
     * @param  bool  $awaitsPublishing
     * @param  bool  $isOff  whether public links are off
     * @param  string  $previewHref
     * @param  Option<string>  $addressNote  what to know about the address a link would use
     * @param  ShareAddressData  $address
     * @param  int  $generation  what a change of the link names; 0 while the record never had one
     * @param  Option<SharedLinkStateData>  $link  none while the record has no open link
     * @param  string  $issueHref
     * @param  string  $showHref
     * @param  string  $updateHref
     * @param  string  $endHref
     */
    public function __construct(
        public readonly string $type,
        public readonly string $id,
        public readonly bool $awaitsPublishing,
        public readonly bool $isOff,
        public readonly string $previewHref,
        public readonly Option $addressNote,
        public readonly ShareAddressData $address,
        public readonly int $generation,
        public readonly Option $link,
        public readonly string $issueHref,
        public readonly string $showHref,
        public readonly string $updateHref,
        public readonly string $endHref,
    ) {}
}
