<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Extensions\Enums\ExtensionStatus;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Where an extension stands, with the version an install that runs or failed is of.
 */
final class ExtensionStanding extends JournalDto
{
    /**
     * @param  ExtensionStatus  $status
     * @param  Option<string>  $versionId
     */
    public function __construct(
        public readonly ExtensionStatus $status,
        public readonly Option $versionId = new None(),
    ) {}
}
