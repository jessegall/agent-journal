<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\Concerns\ParsesOptionalInput;
use App\Deprecated\Http\Requests\Sharing\Concerns\ParsesShareId;
use App\Deprecated\Resolvers\Exceptions\ShareUnavailable;
use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Models\Share;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The share the owner's detail page or reveal action names, the tab the detail shows and the audit page it shows.
 *
 * @deprecated
 */
#[Scoped]
final class ShareRequest extends FormRequest
{
    use ParsesOptionalInput;
    use ParsesShareId;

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
        ];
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

        return ShareResolver::one($id)->resolve();
    }

    /**
     * The audit row the shown audit page starts after, or none for the newest.
     */
    public function auditAfter(): string|null
    {
        return $this->optionalString('auditAfter');
    }
}
