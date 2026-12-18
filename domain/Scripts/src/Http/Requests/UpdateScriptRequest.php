<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\RecordRequest;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;
use Illuminate\Support\Arr;
use Override;

/**
 * The request that changes a script: its name, its source, or both.
 */
final class UpdateScriptRequest extends RecordRequest
{
    use ParsesOptionalInput;

    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:120',
            ],
            'baseSource' => [
                'sometimes',
                'string',
            ],
            'source' => [
                'sometimes',
                'required',
                'string',
                'max:20000',
            ],
        ];
    }

    /**
     * The change the request names.
     */
    public function update(): UpdateScriptData
    {
        $values = Arr::except($this->validated(), ['baseSource']);

        return UpdateScriptData::from($values);
    }

    /**
     * The saved text the writer started from; none when the request names none.
     *
     * @return Option<string>
     */
    public function baseSource(): Option
    {
        return $this->optionalString('baseSource');
    }

    /**
     * The script the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Script
    {
        return Script::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the script's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'script';
    }
}
