<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\SaveSharePreview;

use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Sharing\Contracts\ShareScopeCommand;
use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\SavedSharePreview;
use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The owner previews sharing a root with some of its linked records, under a gateway configuration or, without one,
 * the default; the saved preview lasts ten minutes.
 *
 * @extends SharingCommand<SavedSharePreview>
 *
 * @deprecated
 */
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
