<?php

declare(strict_types=1);

namespace App\Http\Requests\Sharing;

use App\Http\Requests\Concerns\ReadsOptionalInput;
use App\Http\Requests\Sharing\Concerns\ReadsShareId;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Exceptions\ShareUnavailable;
use App\Sharing\Models\Share;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The share the owner's detail page or reveal action names, the tab the detail shows and the audit page it shows.
 */
#[Scoped]
final class ShareRequest extends FormRequest
{
    use ReadsOptionalInput;
    use ReadsShareId;

    public function __construct(#[Resolver]
        private readonly ShareResolver $shareResolver) {}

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

        return $this->shareResolver->byId(strtolower($id))->optional()->resolve()->getOrThrow(ShareUnavailable::for($id));
    }

    /**
     * The audit row the shown audit page starts after, or none for the newest.
     */
    public function auditAfter(): string|null
    {
        return $this->optionalString('auditAfter');
    }
}
