<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Processes;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Commands\IssueEvidencePermit\IssueEvidencePermitCommand;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class IssueEvidencePermitRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'line' => [
                'required',
                'string',
                'max:8192',
            ],
            'working_folder' => [
                'required',
                'string',
                'max:4096',
            ],
            'runner' => [
                'required',
                'string',
                'regex:/^(agent|user):[0-9a-hjkmnp-tv-z]{26}$/i',
            ],
            'byte_cap' => [
                'required',
                'integer',
                'min:1',
            ],
            'seconds_cap' => [
                'required',
                'integer',
                'min:1',
            ],
            'minutes_valid' => [
                'required',
                'integer',
                'min:1',
            ],
        ];
    }

    public function command(string $projectSelectionKey): IssueEvidencePermitCommand
    {
        $line = $this->string('line')->toString();
        $folder = $this->string('working_folder')->toString();
        $runnerText = $this->string('runner')->toString();
        $runner = ActorReference::fromText($runnerText);
        $bytes = $this->integer('byte_cap');
        $seconds = $this->integer('seconds_cap');
        $minutes = $this->integer('minutes_valid');

        return new IssueEvidencePermitCommand(
            line: $line,
            workingFolder: $folder,
            runner: $runner,
            projectSelectionKey: $projectSelectionKey,
            byteCap: $bytes,
            secondsCap: $seconds,
            minutesValid: $minutes,
        );
    }
}
