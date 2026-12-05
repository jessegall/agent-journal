<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SaveSharePreview;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\Support\SavedSharePreview;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;

/**
 * The owner previews sharing a root with some of its linked records, under a gateway configuration or, without one,
 * the default; the saved preview lasts ten minutes.
 *
 * @extends Command<SavedSharePreview>
 */
#[Authorize(SharingPolicy::class, AccessType::CreateShares)]
final readonly class SaveSharePreviewCommand extends Command
{
    public RecordIdentity $root;

    /**
     * @param  list<string>  $selectedIds
     */
    public function __construct(
        Identifiable $root,
        public array $selectedIds,
        public string|null $gatewayConfigurationId = null,
    ) {
        $this->root = RecordIdentity::of($root);
    }
}
