<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Which part of the trial of the wall is asked for.
 */
#[Scoped]
final class ProbePlayWallRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The digest of the unused frame code of the page that tries the wall; none when it names no digest.
     *
     * @return Option<string>
     */
    public function frameDigest(): Option
    {
        return Option::fromValue($this->query('of'))->filter($this->isDigest(...));
    }

    /**
     * Whether it is a digest as it is written.
     */
    private function isDigest(mixed $named): bool
    {
        return is_string($named) && preg_match('/^[0-9a-f]{64}$/D', $named) === 1;
    }

    /**
     * Whether the frames call the address they try to reach.
     */
    public function isPing(): bool
    {
        return $this->route('probe') === 'ping';
    }

    /**
     * Whether the frame with the wall is asked for.
     */
    public function isWalled(): bool
    {
        return $this->route('probe') === 'walled';
    }
}
