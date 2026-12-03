<?php

declare(strict_types=1);

namespace App\Problems\Dtos;

use App\Agents\Casts\LowercaseCast;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use App\Problems\Enums\ProblemAction;
use App\Problems\Enums\ProblemBulkAction;
use App\Problems\Enums\ProblemRowActionType;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\ProhibitedIf;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredUnless;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

/**
 * One console action as the owner asks for it: a row action names the problem and the version the owner saw; Show all
 * names none.
 */
#[ValidationOnRead]
final class ProblemChange extends Dto
{
    public function __construct(
        #[Required]
        public readonly ProblemAction $action,
        #[RequiredUnless('action', 'show-all'), ProhibitedIf('action', 'show-all'), Ulid, WithCast(LowercaseCast::class)]
        public readonly string|null $id = null,
        #[RequiredUnless('action', 'show-all'), ProhibitedIf('action', 'show-all'), Min(1)]
        public readonly int|null $version = null,
    ) {}

    public function command(): ChangeProblemCommand
    {
        if ($this->action === ProblemAction::ShowAll) {
            return new ChangeProblemCommand(ProblemBulkAction::ShowAll);
        }

        $type = ProblemRowActionType::from($this->action->value);
        $version = new ProblemVersion((string) $this->id, (int) $this->version);

        return new ChangeProblemCommand(new ProblemRowAction($type, $version));
    }
}
