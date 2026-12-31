<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Authorization\Exceptions\PolicyRefused;
use App\Authorization\Policy;
use App\Engine\Bus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Records\Exceptions\RecordReferenceMalformed;
use App\Engine\Reflection\Reflector;
use Illuminate\Auth\Access;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Support\ValidationMessages;
use PDOException;
use Throwable;

/**
 * Answers a call of any tool that failed with the words of its refusal, or with one line for any other failure.
 */
final readonly class ToolFailureResponder
{
    public function __construct(private ToolRefusalReporter $refusals) {}

    /**
     * The error answer for the failure, raised for the run that called the tool. A failure that is no refusal goes to the
     * system log with its trace.
     */
    public function responseTo(Tool $tool, Throwable $failure): Response
    {
        return match (true) {
            $failure instanceof RecordMissing,
            $failure instanceof ModelNotFoundException,
            $failure instanceof AuthorizationException => $this->missingResponseOf($tool, $failure),
            $failure instanceof DomainRefusal => $this->refusalOf($tool, $failure),
            $failure instanceof RecordReferenceMalformed => $this->errorOf(
                $tool,
                __('core.mcp.malformed_record', ['text' => $failure->text]),
            ),
            $failure instanceof ValidationException => $this->errorOf($tool, ValidationMessages::from($failure)),
            self::isMetByAnother($failure) => $this->reportedErrorOf($tool, $failure, __('core.mcp.met_by_another')),
            default => $this->reportedErrorOf($tool, $failure, __('core.mcp.failed')),
        };
    }

    /**
     * Whether the database still refused a change after its last try, as others changed the same at once.
     */
    private static function isMetByAnother(Throwable $failure): bool
    {
        return $failure instanceof PDOException
            && in_array((string) $failure->getCode(), Bus\CommandBus::MET_CODES, true);
    }

    /**
     * What a call answers about a record that is gone or that the actor may not use. A tool with a policy says the same for
     * both, unless that policy gives a reason.
     */
    private function missingResponseOf(Tool $tool, Throwable $failure): Response
    {
        foreach (self::reasonIn($failure) as $reason) {
            return $this->refusalOf($tool, PolicyRefused::because($reason));
        }

        if (Reflector::of($tool)->hasAttribute(Policy::class)) {
            return $this->errorOf($tool, __('core.policy.unavailable'));
        }

        foreach (self::missingIn($failure) as $missing) {
            return $this->refusalOf($tool, $missing);
        }

        return $this->errorOf($tool, __('core.policy.unavailable'));
    }

    /**
     * The reason a policy gave for its refusal; none for a refusal without one and for any other failure.
     *
     * @param  Throwable  $failure
     * @return Option<string>
     */
    private static function reasonIn(Throwable $failure): Option
    {
        if (! $failure instanceof AuthorizationException) {
            return None::create();
        }

        return Option::fromValue($failure->response())
            ->flatMap(static fn (Access\Response $response): Option => Option::fromValue($response->message()));
    }

    /**
     * The refusal that names the record that was not found; none for a failure that names none.
     *
     * @param  Throwable  $failure
     * @return Option<DomainRefusal>
     */
    private static function missingIn(Throwable $failure): Option
    {
        if ($failure instanceof DomainRefusal) {
            return Option::fromValue($failure);
        }

        if (! $failure instanceof ModelNotFoundException) {
            return None::create();
        }

        return Option::fromValue($failure->getModel())->map(RecordMissing::of(...));
    }

    /**
     * The answer to a refused call, with the next step of an agent when the refusal names one.
     */
    private function refusalOf(Tool $tool, DomainRefusal $refusal): Response
    {
        $this->refusals->report($tool, $refusal->getMessage());

        return Response::error($refusal->messageForAgent());
    }

    /**
     * The line for a failure the system log keeps.
     */
    private function reportedErrorOf(Tool $tool, Throwable $failure, string $line): Response
    {
        report($failure);

        return $this->errorOf($tool, $line);
    }

    /**
     * The error answer with its line.
     */
    private function errorOf(Tool $tool, string $line): Response
    {
        $this->refusals->report($tool, $line);

        return Response::error($line);
    }
}
