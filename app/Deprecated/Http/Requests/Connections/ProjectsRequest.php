<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Connections;

use App\Deprecated\Http\Requests\Web\TargetFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The Projects page's request: the project its address shows, and the page of its assigned agents and of the others.
 *
 * @deprecated
 */
#[Scoped]
final class ProjectsRequest extends TargetFormRequest
{
    public const string ASSIGNED_PAGE = 'assignedPage';

    public const string OTHER_PAGE = 'otherPage';

    public const string WORKTREE_PAGE = 'worktreePage';

    protected function targetParameter(): string
    {
        return 'project';
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            self::ASSIGNED_PAGE => [
                'nullable',
                'integer',
                'min:1',
            ],
            self::OTHER_PAGE => [
                'nullable',
                'integer',
                'min:1',
            ],
            self::WORKTREE_PAGE => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }

    /** @return array<string, int> */
    public function pagerQuery(): array
    {
        return [
            'page' => max(1, $this->integer('page', 1)),
            self::ASSIGNED_PAGE => $this->assignedPage(),
            self::OTHER_PAGE => $this->otherPage(),
            self::WORKTREE_PAGE => $this->worktreePage(),
        ];
    }

    public function assignedPage(): int
    {
        return $this->integer(self::ASSIGNED_PAGE, 1);
    }

    public function otherPage(): int
    {
        return $this->integer(self::OTHER_PAGE, 1);
    }

    public function worktreePage(): int
    {
        return $this->integer(self::WORKTREE_PAGE, 1);
    }
}
