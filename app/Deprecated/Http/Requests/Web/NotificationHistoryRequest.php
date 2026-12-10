<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Web;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Where a selected read of the bell's history or replay starts, checked only when that read is selected.
 *
 * @deprecated
 */
#[Scoped]
final class NotificationHistoryRequest extends FormRequest
{
    /**
     * The cursor of the older history page the bell asks for.
     */
    public const string PAGE = 'notificationPage';

    /**
     * The cursor replay continues after.
     */
    public const string SINCE = 'since';

    private const int MOST_CURSOR_CHARACTERS = 512;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The older page asked for; the newest without one.
     */
    public function notificationPage(): string|null
    {
        $checked = $this->validate([self::PAGE => ['nullable', 'string', 'max:'.self::MOST_CURSOR_CHARACTERS]]);

        return $checked[self::PAGE] ?? null;
    }

    public function since(): string
    {
        $checked = $this->validate([self::SINCE => ['required', 'string', 'max:'.self::MOST_CURSOR_CHARACTERS]]);

        return $checked[self::SINCE];
    }
}
