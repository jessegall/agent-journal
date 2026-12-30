<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeyedReads;

use App\Engine\Attributes\RawData;

final class Envelope
{
    /**
     * @param  array<string, string>  $values
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public readonly array $values,
        #[RawData('the body a mail server posts')]
        public readonly array $payload,
        public readonly array $extra,
    ) {}

    public function subject(): string
    {
        return $this->payload['subject'] ?? '';
    }

    public function sender(): string
    {
        return $this->values['sender'];
    }
}
