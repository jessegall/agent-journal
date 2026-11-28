<?php

declare(strict_types=1);

namespace App\Bus\Answers;

use App\Support\ActiveEventUnits;
use Illuminate\Database\ConnectionInterface;
use ReflectionMethod;

/**
 * Makes the answer frame of a resolved command handler: its origin named by the method that declares handle, and the
 * answer work of the transaction attempt it runs in.
 */
final readonly class AnswerFrames
{
    public function __construct(
        private ActiveEventUnits $units,
        private ConnectionInterface $database,
        private ChildCommands $children,
    ) {}

    public function forHandler(object $handler): AnswerFrame
    {
        $declaring = new ReflectionMethod($handler, 'handle')->getDeclaringClass()->getName();
        $origin = new CommandAnswerOrigin("{$declaring}::handle", $this->children);
        $work = $this->units->workFor($this->database)->getOrCall(AnswerWork::outsideUnit(...));

        return new AnswerFrame($origin, $work);
    }
}
