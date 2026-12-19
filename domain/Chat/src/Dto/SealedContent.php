<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * The content a mark keeps sealed, with the source it is sealed to, for the dialog of its action alone.
 */
final class SealedContent extends JournalDto
{
    /**
     * @param  MarkBinding  $binding
     * @param  Option<string>  $snapshot  none for a mark of public facts only
     */
    public function __construct(public readonly MarkBinding $binding, public readonly Option $snapshot) {}
}
