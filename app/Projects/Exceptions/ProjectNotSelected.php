<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A write that needs one project was sent while no single project was chosen, such as from All projects.
 *
 * @deprecated
 */
final class ProjectNotSelected extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function forSelection(): self
    {
        return new self('Choose the project this belongs to.');
    }

    public static function forAgentWithoutProject(): self
    {
        return new self('You cannot make this because it belongs to a project and you have no project.');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }

    protected function status(): int
    {
        return 422;
    }
}
