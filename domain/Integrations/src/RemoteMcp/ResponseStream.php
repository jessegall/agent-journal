<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\RemoteMessage;
use GuzzleHttp\Psr7\StreamDecoratorTrait;
use GuzzleHttp\Psr7\Utils;
use Override;
use Psr\Http\Message\StreamInterface;

/**
 * Takes in what a remote server sends and ends the transfer as soon as the whole answer to the request is there, so a
 * server that keeps its stream open is not waited for.
 */
final class ResponseStream implements StreamInterface
{
    use StreamDecoratorTrait;

    private readonly StreamInterface $stream;

    /**
     * The line that has not ended yet.
     *
     * @var Option<string>
     */
    private Option $openLine;

    /**
     * Whether the answer to the request came in.
     */
    private bool $isCompleted = false;

    /**
     * @param  Option<int|string>  $requestId
     */
    public function __construct(private readonly Option $requestId = new None())
    {
        $this->stream = Utils::streamFor();
        $this->openLine = new None();
    }

    /**
     * Whether the answer to the request came in, also when more could have followed.
     */
    public function isCompleted(): bool
    {
        return $this->isCompleted;
    }

    /**
     * Keeps the bytes; takes none once the answer is there, which ends the transfer.
     *
     * @param  string  $string
     * @return int
     */
    #[Override]
    public function write($string): int
    {
        $written = $this->stream->write($string);
        $lines = explode("\n", implode([...$this->openLine, $string]));

        $this->openLine = Option::fromValue(array_pop($lines));
        $this->isCompleted = $this->isCompleted || array_any($lines, $this->isResponse(...));

        if ($this->isCompleted) {
            return 0;
        }

        return $written;
    }

    /**
     * Whether the line of an event stream holds the answer to the request.
     */
    private function isResponse(string $line): bool
    {
        return str_starts_with($line, 'data:') && RemoteMessage::read(substr($line, 5))
            ->filter(fn (RemoteMessage $message): bool => $message->isResponseTo($this->requestId))
            ->isDefined();
    }
}
