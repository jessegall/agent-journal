<?php

declare(strict_types=1);

namespace Domain\Autofill\Data;

use App\Engine\Data\JournalData;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * What the drafter gives the fields of a form.
 */
final class FillDraftData extends JournalData
{
    /**
     * @param  list<DraftValueData>  $values
     */
    public function __construct(
        #[Min(1)]
        #[DataCollectionOf(DraftValueData::class)]
        public readonly array $values,
    ) {}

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

        return self::validateAndCreate(['values' => $values]);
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
