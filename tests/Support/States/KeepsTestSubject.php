<?php

declare(strict_types=1);

namespace Tests\Support\States;

use App\Engine\Enums\NoSubject;
use App\Stacks\References\SubjectReference;

/**
 * A fixture state's subject, kept as its own values from the TestStart it was made from, so a restored frame answers
 * the same subject.
 */
trait KeepsTestSubject
{
    private string|null $testSubjectId = null;

    private int $testSubjectRun = 0;

    public function subject(): SubjectReference|NoSubject
    {
        return $this->testSubjectId === null
            ? NoSubject::None
            : new SubjectReference($this->testSubjectId, $this->testSubjectRun);
    }

    private function keepTestSubject(TestStart $start): void
    {
        if ($start->subject instanceof SubjectReference) {
            $this->testSubjectId = $start->subject->id;
            $this->testSubjectRun = $start->subject->runNumber;
        }
    }
}
