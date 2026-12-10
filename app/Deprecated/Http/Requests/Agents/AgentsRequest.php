<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Agents;

use App\Deprecated\Http\Requests\Web\TargetFormRequest;
use App\Deprecated\Support\NumberedPage;
use Illuminate\Container\Attributes\Scoped;

/**
 * A visit to the Agents page, which may name the agent read beside the list.
 *
 * @deprecated
 */
#[Scoped]
final class AgentsRequest extends TargetFormRequest
{
    /**
     * The most records a record tab of the agent sends at a time.
     */
    public const int RECORD_PAGE_LIMIT = 25;

    /**
     * The query value that names the page of a record tab's list.
     */
    public const string PAGE = 'page';

    protected function targetParameter(): string
    {
        return 'agent';
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:200',
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }

    /**
     * The words a record tab of the agent searches its list for, none for every record.
     */
    public function searchWords(): string
    {
        return $this->string('search')->trim()->toString();
    }

    /**
     * The page of a record tab's list asked for, the first when none is named.
     */
    public function recordPage(): NumberedPage
    {
        return new NumberedPage($this->integer(self::PAGE, 1), self::RECORD_PAGE_LIMIT);
    }
}
