<?php

declare(strict_types=1);

namespace App\Http\Requests\Problems;

use App\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use App\Problems\Enums\ProblemAction;
use App\Problems\Enums\ProblemBulkAction;
use App\Problems\Enums\ProblemRowActionType;
use App\Problems\Values\ProblemRowAction;
use App\Problems\Values\ProblemVersion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One console action: a row action names the problem and the version the owner saw; Fix all and Show all name none.
 */
final class ChangeProblemRequest extends FormRequest
{
    private const string BULK = 'action,fix-all,show-all';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'action' => [
                'required',
                Rule::enum(ProblemAction::class),
            ],
            'id' => [
                'required_unless:'.self::BULK,
                'prohibited_if:'.self::BULK,
                'ulid',
            ],
            'version' => [
                'required_unless:'.self::BULK,
                'prohibited_if:'.self::BULK,
                'integer',
                'min:1',
            ],
        ];
    }

    public function command(): ChangeProblemCommand
    {
        $action = $this->enum('action', ProblemAction::class);

        $change = match ($action) {
            ProblemAction::FixAll => ProblemBulkAction::FixAll,
            ProblemAction::ShowAll => ProblemBulkAction::ShowAll,
            default => new ProblemRowAction(ProblemRowActionType::from((string) $action?->value), $this->version()),
        };

        return new ChangeProblemCommand($change);
    }

    private function version(): ProblemVersion
    {
        return new ProblemVersion($this->string('id')->lower()->toString(), $this->integer('version'));
    }
}
