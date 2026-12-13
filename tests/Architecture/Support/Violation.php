<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * One use of code a domain may not use.
 */
final readonly class Violation
{
    public function __construct(
        public string $file,
        public int $line,
        public string $subject,
        public string $usingDomain,
        public string $owner,
        public ViolationType $type,
        public string $detail = '',
    ) {}

    /**
     * @return string
     */
    public function reason(): string
    {
        return $this->type->reason($this);
    }

    /**
     * Where it is, what kind it is, what it names and whose that is, which a fixture compares without the wording.
     *
     * @return array{int, ViolationType, string, string}
     */
    public function key(): array
    {
        return [
            $this->line,
            $this->type,
            $this->subject,
            $this->owner,
        ];
    }
}
