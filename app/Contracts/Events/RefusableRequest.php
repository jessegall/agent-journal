<?php

declare(strict_types=1);

namespace App\Contracts\Events;

use App\Values\StackTarget;

/**
 * A question every listener answers while it is dispatched by refusing it or leaving it: it keeps who refused and
 * which sessions answered, so the asker sees both once the dispatch returns.
 */
interface RefusableRequest extends AnsweredAtOnce
{
    public function refuse(StackTarget $target): void;

    /**
     * The session took the question and let it pass.
     */
    public function allow(StackTarget $target): void;

    /**
     * @return list<string>
     */
    public function blockingAgentIds(): array;

    /**
     * @return list<string>
     */
    public function answeredSessionIds(): array;
}
