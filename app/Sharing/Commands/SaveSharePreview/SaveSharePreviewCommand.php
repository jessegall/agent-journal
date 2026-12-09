<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SaveSharePreview;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Models\Support\Contracts\Identifiable;
use App\Sharing\Contracts\ShareScopeCommand;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\SharingCommand;
use App\Sharing\Support\SavedSharePreview;
use App\Support\Data\RecordIdentity;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The owner previews sharing a root with some of its linked records, under a gateway configuration or, without one,
 * the default; the saved preview lasts ten minutes.
 *
 * @extends SharingCommand<SavedSharePreview>
 */
#[HandledBy(SaveSharePreviewHandler::class)]
#[Authorize(SharingPolicy::class, AccessType::CreateShares)]
final readonly class SaveSharePreviewCommand extends SharingCommand implements ShareScopeCommand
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

    /**
     * The id of the gateway configuration the owner chose, none for the default.
     *
     * @return Option<string>
     */
    public function selectedGatewayId(): Option
    {
        return Option::fromValue($this->gatewayConfigurationId);
    }

    /**
     * @return Option<RecordIdentity>
     */
    public function namedShareRoot(): Option
    {
        return new Some($this->root);
    }

    /**
     * @return Option<string>
     */
    public function sharePreviewId(): Option
    {
        return None::create();
    }
}
