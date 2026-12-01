<?php

declare(strict_types=1);

namespace App\Http\Requests\Sharing;

use App\Http\Requests\Concerns\ReadsOptionalText;
use App\Http\Requests\Sharing\Concerns\ReadsShareId;
use App\Models\Sharing\Share;
use App\Sharing\Exceptions\ShareUnavailable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The share the owner's detail page or reveal action names, the tab the detail shows and the audit page it shows.
 */
final class ShareRequest extends FormRequest
{
    use ReadsOptionalText;
    use ReadsShareId;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'auditAfter' => [
                'nullable',
                'string',
                'ulid',
            ],
            'tab' => [
                'nullable',
                'string',
                'max:40',
            ],
        ];
    }

    /**
     * The tab of the share the reader chose, or the page's first tab when it chose none.
     */
    public function chosenTab(string $firstTab): string
    {
        if ($this->filled('tab')) {
            return $this->string('tab')->toString();
        }

        return $firstTab;
    }

    /**
     * The share the page's route names; an address that is no share id finds none.
     *
     * @throws NotFoundHttpException
     * @throws ShareUnavailable
     */
    public function share(): Share
    {
        $id = $this->shareId();

        if (! Str::isUlid($id)) {
            throw new NotFoundHttpException();
        }

        return Share::findById(strtolower($id))->getOrThrow(ShareUnavailable::for($id));
    }

    /**
     * The audit row the shown audit page starts after, or none for the newest.
     */
    public function auditAfter(): string|null
    {
        return $this->optionalText('auditAfter');
    }
}
