<?php

declare(strict_types=1);

namespace Domain\Autofill\Dtos;

use App\Engine\Data\JournalDto;

/**
 * What the drafter replied: the text it gave each field, by the field's name.
 */
final class DrafterReply extends JournalDto
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(public readonly array $values = []) {}
}
