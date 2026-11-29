<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A binding's start refused before any grant: another host, another root or folder, another agent, or a driver
 * the binding may not start.
 */
final class BindingRuntimeRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function notTheHost(string $bindingId): self
    {
        return new self("Only the host of binding {$bindingId} starts its main runtime.");
    }

    public static function notTheRoot(string $bindingId): self
    {
        return new self("Binding {$bindingId} starts only in its own registered folder.");
    }

    public static function notTheMainAgent(string $bindingId): self
    {
        return new self("Binding {$bindingId} starts only its own main agent.");
    }

    public static function environmentUnassigned(string $bindingId): self
    {
        return new self(
            "Binding {$bindingId} works in no environment yet: assign it one of its project's environments in Settings.",
        );
    }

    public static function agentUnassigned(string $agentId): self
    {
        return new self("Agent {$agentId} has no project and cannot start in a linked folder.");
    }

    public static function agentMoved(string $agentId, string $bindingId): self
    {
        return new self("Agent {$agentId} no longer works in the folder of binding {$bindingId}.");
    }

    public static function notReconciled(string $bindingId): self
    {
        return new self(
            "Binding {$bindingId} starts again once its relay has reported what became of its earlier sessions.",
        );
    }

    public static function providerUnavailable(string $bindingId, string $reason): self
    {
        return new self("Binding {$bindingId} cannot start this driver: {$reason}");
    }

    public static function otherProjectsEnvironment(string $bindingId): self
    {
        return new self("Binding {$bindingId} works only in an environment of its own project.");
    }

    public static function grantRevoked(string $bindingId): self
    {
        return new self("The placement grant on binding {$bindingId} was revoked.");
    }

    public static function placementChanged(string $bindingId): self
    {
        return new self(
            "The placement on binding {$bindingId} changed since it was granted: its root, generation, host or agent.",
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Forbidden;
    }

    protected function status(): int
    {
        return 403;
    }
}
