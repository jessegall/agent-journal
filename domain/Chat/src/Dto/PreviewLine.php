<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a chat may show of something an agent did: a short title and, when it is safe, a muted subject beside it.
 */
final readonly class PreviewLine
{
    /**
     * @param  string  $title
     * @param  Option<string>  $subject
     */
    public function __construct(public string $title, public Option $subject = new None()) {}
}
