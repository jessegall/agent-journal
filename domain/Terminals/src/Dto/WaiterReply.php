<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Drivers\Data\TerminalProcessWorkData;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Enums\WaiterAction;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * The answer to a waiter that asks for process work: the changes, a line for its driver, and the headers beside them.
 */
final class WaiterReply extends JournalDto
{
    /**
     * @param  TerminalProcessWorkData  $work
     * @param  array<string, string>  $headers
     * @param  Option<string>  $line
     */
    public function __construct(
        public readonly TerminalProcessWorkData $work,
        public readonly array $headers = [],
        public readonly Option $line = new None(),
    ) {}

    /**
     * The answer with one header more.
     */
    public function with(WaiterHeader $header, string $value): self
    {
        return clone ($this, ['headers' => [
            ...$this->headers,
            $header->value => $value,
        ]]);
    }

    /**
     * The answer that has the waiter ask again soon.
     */
    public function pollSoon(): self
    {
        return $this->with(WaiterHeader::PollSoon, 'yes');
    }

    /**
     * The answer that has the waiter interrupt the driver's turn.
     */
    public function withInterrupt(): self
    {
        return $this->with(WaiterHeader::DeliveryMethod, WaiterAction::Interrupt->value);
    }

    /**
     * The answer that has the waiter leave the question about the newer files of the digest for the display.
     */
    public function withUpdateQuestion(string $digest): self
    {
        return new self($this->work, [
            ...$this->headers,
            TerminalSignRequest::DIGEST_HEADER => $digest,
            __('terminals.update_offer.question_header') => 'yes',
        ], $this->line);
    }

    /**
     * The answer with a line for the driver.
     */
    public function withLine(DriverLine $line): self
    {
        $reply = new self($this->work, $this->headers, new Some($line->text));

        return $line->deliveryMethod
            ->map($reply->with(WaiterHeader::DeliveryMethod, ?))
            ->getOrElse($reply);
    }

    /**
     * The response, without content when there is neither work nor a line.
     */
    public function toResponse(): Response|JsonResponse
    {
        foreach ($this->line as $line) {
            $content = [
                ...$this->work->toArray(),
                'line' => $line,
            ];

            return new JsonResponse($content, headers: $this->headers);
        }

        if ($this->work->isEmpty()) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: $this->headers);
        }

        return new JsonResponse($this->work, headers: $this->headers);
    }
}
