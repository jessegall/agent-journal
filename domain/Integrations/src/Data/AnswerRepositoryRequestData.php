<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Domain\Integrations\Enums\RepositoryAnswer;

/**
 * What the user of an account answers, for one repository or for each that waits.
 */
final class AnswerRepositoryRequestData extends CommandData
{
    /**
     * @param  RepositoryAnswer  $answer
     * @param  string  $repository  written owner/name; empty for each that waits
     */
    public function __construct(
        public readonly RepositoryAnswer $answer,
        public readonly string $repository = '',
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(RepositoryAnswer $answer, string $repository = ''): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
