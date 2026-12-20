<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use App\Engine\Options\Option;
use Closure;
use Domain\Integrations\Dto\RemoteMessage;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Gives the answer to a request of a remote server as soon as it is there, also when the server leaves its stream open.
 */
final class EndlessStreamMiddleware
{
    /**
     * The status and headers the transfer in hand started with.
     */
    private ResponseInterface $head;

    public function __construct()
    {
        $this->head = new Response();
    }

    /**
     * The handler that sends a request into a stream which ends with its answer.
     */
    public function __invoke(callable $handler): Closure
    {
        return $this->send($handler, ?, ?);
    }

    /**
     * Sends the request, and takes a transfer its own answer ended for a whole one.
     *
     * @param  callable  $handler
     * @param  RequestInterface  $request
     * @param  array<string, mixed>  $options
     * @return PromiseInterface
     */
    private function send(callable $handler, RequestInterface $request, array $options): PromiseInterface
    {
        $output = new ResponseStream(self::idOf($request));

        $options['sink'] = $output;
        $options['on_headers'] = $this->keepHead(...);

        unset($options['stream']);

        return $handler($request, $options)->otherwise(function (mixed $failure) use ($output): PromiseInterface {
            if (! $output->isCompleted()) {
                return Create::rejectionFor($failure);
            }

            $output->rewind();

            return Create::promiseFor($this->head->withBody($output));
        });
    }

    /**
     * Keeps the status and headers of the transfer.
     */
    private function keepHead(ResponseInterface $response): void
    {
        $this->head = $response;
    }

    /**
     * The id of the request in its JSON; none for a message that expects no answer.
     *
     * @param  RequestInterface  $request
     * @return Option<int|string>
     */
    private static function idOf(RequestInterface $request): Option
    {
        return RemoteMessage::read((string) $request->getBody())->flatMap(
            static fn (RemoteMessage $message): Option => $message->id,
        );
    }
}
