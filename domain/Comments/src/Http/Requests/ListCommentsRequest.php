<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Requests;

use App\Deprecated\Http\Requests\Concerns\ParsesOptionalInput;
use App\Deprecated\Http\Requests\RecordTargetRequest;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Reads\Dtos\PageSize;
use Illuminate\Container\Attributes\Scoped;

/**
 * A page of one record's comments, after a comment id when reading on.
 *
 * @deprecated
 */
#[Scoped]
final class ListCommentsRequest extends RecordTargetRequest
{
    use ParsesOptionalInput;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'target' => $this->targetRules(),
            'after' => [
                'nullable',
                'ulid',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:'.IdListPage::LARGEST_LIMIT,
            ],
        ];
    }

    public function page(): IdListPage
    {
        $afterId = $this->optionalLowercaseString('after');
        $limit = PageSize::of($this->optionalInteger('per_page'))->records;

        return new IdListPage(
            $afterId,
            $limit,
        );
    }
}
