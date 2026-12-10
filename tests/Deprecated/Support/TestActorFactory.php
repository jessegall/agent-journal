<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Tests\Deprecated\Support\TestId;

/**
 * Builds a test user's actor and a test record's identity from their plain numbers, so a test names the number and
 * never converts it itself.
 */
final class TestActorFactory
{
    public static function user(int $number): ActorReference
    {
        return ActorReference::forUser(TestId::of($number));
    }

    public static function userIdentity(int $number): ActorReference
    {
        return ActorReference::ofClass(User::class, TestId::of($number));
    }

    public static function record(string $alias, int $number): RecordIdentity
    {
        return new RecordIdentity($alias, TestId::of($number));
    }

    public static function agentIdentity(int $number): ActorReference
    {
        return ActorReference::ofClass(Agent::class, TestId::of($number));
    }

    /**
     * The stack of test agent $agent in its test session $session.
     */
    public static function stack(int $agent, int $session): StackTarget
    {
        return new StackTarget(TestId::of($agent), TestId::of($session));
    }

    /**
     * The access settings that make test user $number the journal's owner.
     */
    public static function accessSettings(int $number): AccessConfiguration
    {
        return new AccessConfiguration(TestId::of($number));
    }

    /**
     * The identity of hook call $hookId from test agent $agent in its test session $session.
     */
    public static function hookIdentity(int $agent, int $session, string $hookId, string $inputDigest): HookIdentity
    {
        return new HookIdentity(TestId::of($agent), TestId::of($session), $hookId, $inputDigest);
    }
}
