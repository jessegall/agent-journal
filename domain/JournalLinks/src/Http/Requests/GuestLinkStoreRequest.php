<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use App\Http\Requests\RecordRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Dto\GuestRequested;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What a user chose for a guest link of the chat the address names.
 */
#[Scoped]
final class GuestLinkStoreRequest extends RecordRequest
{
    /**
     * How long a visit may last, in minutes.
     */
    private const array DURATIONS = [60, 1440, 10080, 43200];

    /**
     * The chat the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): ApiRecord
    {
        $filters = InboxFilters::all()->only($this->recordId());

        return $this->makeApi(InboxesApi::class)->findMany($filters)->first() ?? throw new NotFoundHttpException();
    }

    /**
     * @return array<string, list<mixed>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(['read'])],
            'minutes' => ['required', 'integer', Rule::in(self::DURATIONS)],
            'earlier' => ['required', 'boolean'],
            'secretDigest' => ['required', 'string', 'regex:/^[0-9a-f]{64}$/D'],
            'operationId' => ['required', 'uuid'],
            'replaces' => ['sometimes', 'string', 'ulid'],
        ];
    }

    /**
     * What was chosen.
     */
    public function requested(): GuestRequested
    {
        return new GuestRequested(
            $this->integer('minutes'),
            $this->boolean('earlier'),
            $this->string('secretDigest')->toString(),
            $this->string('operationId')->lower()->toString(),
            Option::fromValue($this->validated('replaces')),
        );
    }

    /**
     * The route value that holds the inbox's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'inbox';
    }
}
