<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Fails a value that is not a list of uploaded files, or holds a file that did not arrive whole or is past the limit.
 *
 * @deprecated
 */
final readonly class FileListRule implements ValidationRule
{
    private const int BYTES_IN_A_KILOBYTE = 1024;

    public function __construct(private int $kilobyteLimit) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->isAllowedFileList($value)) {
            return;
        }

        $fail("The :attribute must be uploaded files of at most {$this->kilobyteLimit} kilobytes each.");
    }

    private function isAllowedFile(mixed $item): bool
    {
        $byteLimit = $this->kilobyteLimit * self::BYTES_IN_A_KILOBYTE;

        return $item instanceof UploadedFile && $item->isValid() && $item->getSize() <= $byteLimit;
    }

    /** @phpstan-assert-if-true =array<array-key, mixed> $value */
    private function isAllowedFileList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && array_all($value, $this->isAllowedFile(...));
    }
}
