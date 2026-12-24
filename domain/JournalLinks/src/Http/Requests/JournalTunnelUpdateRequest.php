<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\JournalLinks\Data\UpdateTunnelAccessData;
use Domain\JournalLinks\Support\SavedTunnelKeyReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * What a tunnel is opened with, as an owner of the journal typed it: its server, its key, or the key they saved as a
 * secret.
 */
#[Scoped]
final class JournalTunnelUpdateRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * Only an owner opens the journal to the outside.
     */
    public function authorize(CurrentActor $current, JournalOwners $owners): bool
    {
        return $owners->includes($current->actor());
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'server' => ['nullable', 'string'],
            'key' => ['nullable', 'string'],
            'secret' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * What was typed or chosen, for the command to check.
     */
    public function access(SavedTunnelKeyReader $saved, CurrentActor $current): UpdateTunnelAccessData
    {
        $key = $this->optionalString('secret')
            ->map(fn (string $token): string => self::savedKey($saved->valueOf($token, $current->actor()->actorId())))
            ->orElse($this->optionalString('key'));

        return UpdateTunnelAccessData::from([
            'server' => $this->optionalString('server'),
            'key' => $key,
        ]);
    }

    /**
     * The key that was saved, refused when it is gone.
     *
     * @param  Option<string>  $saved
     * @return string
     */
    private static function savedKey(Option $saved): string
    {
        return $saved->getOrCall(static fn (): never => throw ValidationException::withMessages([
            'key' => __('journal-links.address.no_secret'),
        ]));
    }
}
