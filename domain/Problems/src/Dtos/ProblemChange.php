<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Casts\LowercaseCast;
use Domain\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use Domain\Problems\Enums\ProblemAction;
use Domain\Problems\Enums\ProblemBulkAction;
use Domain\Problems\Enums\ProblemItemActionType;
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
 *
 * @deprecated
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

        $type = ProblemItemActionType::from($this->action->value);
        $version = new ProblemVersion((string) $this->id, (int) $this->version);

        return new ChangeProblemCommand(new ProblemItemAction($type, $version));
    }
}
