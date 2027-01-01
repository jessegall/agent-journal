<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordMomentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a guest joined a chat, and what the guest reads of it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class GuestMomentData extends RecordMomentData
{
    /**
     * @param  PageComponentData  $component
     * @param  string  $about
     * @param  string  $label
     * @param  string  $name  who joined
     * @param  string  $line  from where the guest reads
     */
    public function __construct(
        PageComponentData $component,
        string $about,
        string $label,
        public readonly string $name,
        public readonly string $line,
    ) {
        parent::__construct($component, $about, $label);
    }
}
