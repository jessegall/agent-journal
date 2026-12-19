<?php

declare(strict_types=1);

namespace Domain\Autofill\Data;

use App\Engine\Data\CommandData;
use App\Http\Enums\DialogDraftStatus;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;

/**
 * What came of the drafter's turn: the fields of the form filled with its values, or refused unfilled.
 */
final class UpdateDraftData extends CommandData
{
    /**
     * @param  DialogDraftStatus  $status
     * @param  list<DraftValueData>  $values
     */
    public function __construct(
        public readonly DialogDraftStatus $status,
        #[DataCollectionOf(DraftValueData::class)]
        #[RequiredIf('status', DialogDraftStatus::Filled->value)]
        public readonly array $values = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  DialogDraftStatus  $status
     * @param  list<DraftValueData>  $values
     * @return static
     */
    public static function new(DialogDraftStatus $status, array $values = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its status given.
     */
    public static function fromDialogDraftStatus(DialogDraftStatus $status): self
    {
        return self::new($status);
    }

    /**
     * The values the tool's argument holds by the name of their field.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $given = $request->array('values');
        $values = [];

        foreach ($given as $name => $value) {
            $values[] = [
                'name' => $name,
                'value' => $value,
            ];
        }

        return self::validateAndCreate([
            'status' => DialogDraftStatus::Filled,
            'values' => $values,
        ]);
    }

    /**
     * The names of the fields that get a value.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return array_column($this->values, 'name');
    }
}
