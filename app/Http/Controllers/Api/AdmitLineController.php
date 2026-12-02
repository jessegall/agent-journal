<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Access\Contracts\ShellAdmission;
use App\Access\Data\AdmissionRefusal;
use App\Actors\Contracts\AgentTexts;
use App\Api\Processes\AdmitLinePayload;
use App\Api\Processes\LineAdmitted;
use App\Processes\Data\ExecutionContext;
use App\Support\Exceptions\LineRefused;

/**
 * Admits one line through the shell admission and answers the run it admitted, or refuses with why and what to do.
 */
final readonly class AdmitLineController
{
    public function __construct(private AgentTexts $texts) {}

    /**
     * @throws LineRefused
     */
    public function __invoke(AdmitLinePayload $call, ShellAdmission $admissions): LineAdmitted
    {
        $context = new ExecutionContext($call->dialect, $call->workingFolder, $call->workingFolder);
        $admission = $admissions->admit($call->line, $call->dialect, $context, $call->requestKey->value);

        if ($admission->decision instanceof AdmissionRefusal) {
            throw LineRefused::for($admission->decision, $this->texts);
        }

        return LineAdmitted::from(['runId' => $admission->runId()]);
    }
}
