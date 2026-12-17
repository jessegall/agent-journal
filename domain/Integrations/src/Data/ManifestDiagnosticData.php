<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\ManifestProblem;
use Domain\Integrations\Exceptions\ManifestRefused;

/**
 * Why a service file was left out: the file, the field and the problem, never a value from the file.
 */
final class ManifestDiagnosticData extends JournalData
{
    public function __construct(
        public readonly string $file,
        public readonly string $field,
        public readonly ManifestProblem $problem,
    ) {}

    /**
     * The diagnostic of the problem at the field of the file.
     */
    public static function of(string $file, string $field, ManifestProblem $problem): self
    {
        return new self($file, $field, $problem);
    }

    /**
     * The diagnostic of a refusal of the file.
     */
    public static function fromRefusal(string $file, ManifestRefused $refused): self
    {
        return new self($file, $refused->field, $refused->problem);
    }

    /**
     * The diagnostic as a person reads it.
     */
    public function line(): string
    {
        return __('integrations.manifest.left_out', [
            'file' => $this->file,
            'field' => $this->field,
            'problem' => $this->problem->label(),
        ]);
    }
}
