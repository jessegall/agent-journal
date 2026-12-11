<?php

declare(strict_types=1);

namespace Tests\Fixtures\InlineArguments;

/**
 * Arguments that work something out inline, beside the named and bound ones the inline argument check lets through.
 */
final class CopyService
{
    private const string DEEP = 'deep';

    public function copyHashedInline(string $source, string $target): void
    {
        $this->copy(hash(
            'sha256',
            $source,
        ), $target);
    }

    public function copyKeyedInline(string $source, string $target): void
    {
        $this->copy(md5("copy|{$source}|{$target}"), $target);
    }

    public function copyJoinedInline(string $source, string $target): void
    {
        $this->copy(md5($source.'|'.$target), $target);
    }

    public function copyCreatedInline(string $source, string $target): void
    {
        $this->append(
            $this->copyKey($source, $target),
            $target,
        );
    }

    public function copyByRule(string $target): void
    {
        $this->append(
            self::rule('sha256', self::DEEP),
            $target,
        );
    }

    public function copyNamed(string $source, string $target): void
    {
        $this->copy($this->copyKey($source, $target), $target);
    }

    public function copyBound(string $source, string $target): void
    {
        $key = hash('sha256', $source);
        $this->copy($key, $target);
    }

    public function copyLater(string $target): void
    {
        $this->later(function () use ($target): void {
            $this->copy('copy', $target);
        });
    }

    public function copyPrefixedInline(string $source, string $target): void
    {
        $this->append(
            'copy_'.str_replace('.', '_', $source),
            $target,
        );
    }

    public static function forSource(string $source): self
    {
        return new self(
            'copy_'.strtolower($source),
            self::DEEP,
        );
    }

    private function copyKey(string $source, string $target): string
    {
        return hash('sha256', "copy|{$source}|{$target}");
    }

    private function copy(string $copyKey, string $target): void {}

    private function append(string $copyKey, string $target): void {}

    private static function rule(string $algorithm, string $mode): string
    {
        return "{$algorithm}:{$mode}";
    }

    private function later(callable $work): void {}

    public function __construct(private string $copyName = '', private string $depth = self::DEEP) {}
}
