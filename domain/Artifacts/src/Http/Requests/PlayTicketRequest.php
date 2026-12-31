<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A one-time code sent to the door, and what the browser says about who sends it.
 */
#[Scoped]
abstract class PlayTicketRequest extends FormRequest
{
    /**
     * A request without a one-time code is refused by the door itself, as a validation error would lead back to a page.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The one-time code the form holds; none when it holds no text.
     *
     * @return Option<string>
     */
    public function ticket(): Option
    {
        return Option::fromValue($this->post('ticket'))->filter(is_string(...));
    }

    /**
     * The origin of the page that sent it, empty when the browser names none.
     */
    public function senderOrigin(): string
    {
        return (string) $this->header('Origin');
    }

    /**
     * Whether it is posted, and the browser says from this relation to the door and into this place.
     */
    protected function comesAs(string $site, string $destination): bool
    {
        return $this->isMethod('POST') && $this->header('Sec-Fetch-Site') === $site
            && $this->header('Sec-Fetch-Dest') === $destination;
    }
}
