<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Classification;

use App\Deprecated\Access\Dtos\ClassFact;
use App\Deprecated\Access\Dtos\ShellNode;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Dtos\SyntaxOrigin;
use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Dtos\HereDocument;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\RedirectType;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\UnresolvedType;

/**
 * What a node's redirects do by themselves: < reads its target, > >> >| write it, <>
 * does both, duplications and closes touch no file, /dev/null and the fixed descriptors are harmless, /dev/tcp and
 * /dev/udp reach the network, and any other special endpoint or a target known only at run time is unresolved.
 *
 * @deprecated
 */
final readonly class RedirectFact
{
    private const array HARMLESS_ENDPOINTS = [
        '/dev/null',
        '/dev/stdin',
        '/dev/stdout',
        '/dev/stderr',
        '-',
    ];

    /**
     * @return list<ClassFact>
     */
    public function factsOf(ShellNode $node): array
    {
        $redirectFacts = array_map(fn (Redirect $redirect) => $this->factsOfRedirect($node, $redirect), $node->redirects);

        return array_merge(...$redirectFacts);
    }

    /**
     * @return list<UnresolvedFact>
     */
    public function unresolvedOf(ShellNode $node): array
    {
        $unresolved = [];

        foreach ($node->redirects as $redirect) {
            $endpoint = $this->endpoint($redirect);

            if ($this->hasUnknownFileTarget($endpoint, $redirect)) {
                $unresolved[] = new UnresolvedFact(
                    UnresolvedType::DynamicWord,
                    $node->id,
                    AgentText::of('core.shell.redirect_target_dynamic'),
                );
            } elseif ($this->hasUnknownDevice($endpoint)) {
                $agentText = AgentText::of('core.shell.special_file', ['endpoint' => $endpoint]);

                $unresolved[] = new UnresolvedFact(
                    UnresolvedType::UnsupportedSyntax,
                    $node->id,
                    $agentText,
                );
            }
        }

        return $unresolved;
    }

    /**
     * @return list<ClassFact>
     */
    private function factsOfRedirect(ShellNode $node, Redirect $redirect): array
    {
        $endpoint = $this->endpoint($redirect);

        if ($this->needsNoFileFact($endpoint, $redirect)) {
            return [];
        }

        if ($this->isNetworkDevice($endpoint)) {
            return [
                new ClassFact(
                    ShellClass::Network,
                    $node->id,
                    new SyntaxOrigin('redirect'),
                    "The redirect to {$endpoint} opens a network connection.",
                ),
            ];
        }

        $classes = $this->classesOf($redirect->type);

        return array_map(
            fn (ShellClass $class) => new ClassFact(
                $class,
                $node->id,
                new SyntaxOrigin('redirect'),
                "The {$redirect->type->value} redirect uses {$endpoint}.",
            ),
            $classes,
        );
    }

    /**
     * @return list<ShellClass>
     */
    private function classesOf(RedirectType $type): array
    {
        return match ($type) {
            RedirectType::Input => [ShellClass::Read],
            RedirectType::Output, RedirectType::Append, RedirectType::Clobber => [ShellClass::Write],
            RedirectType::ReadWrite => [
                ShellClass::Read,
                ShellClass::Write,
            ],
            RedirectType::DuplicateInput,
            RedirectType::DuplicateOutput,
            RedirectType::Close,
            RedirectType::HereDocument,
            RedirectType::HereString => [],
        };
    }

    /**
     * Whether the redirect names a file it reads or writes, as opposed to a descriptor or inline text.
     */
    private function touchesFiles(Redirect $redirect): bool
    {
        return $this->classesOf($redirect->type) !== [];
    }

    private function endpoint(Redirect $redirect): string|null
    {
        if ($this->hasHereDocument($redirect)) {
            return '';
        }

        return $redirect->target->literal();
    }

    private function isHarmless(string $endpoint): bool
    {
        return in_array($endpoint, self::HARMLESS_ENDPOINTS, true) || preg_match('#^/dev/fd/[0-9]+$#', $endpoint) === 1;
    }

    private function isUnknownDevice(string $endpoint): bool
    {
        return str_starts_with($endpoint, '/dev/') && ! $this->isHarmless($endpoint) && ! str_starts_with(
            $endpoint,
            '/dev/tcp/',
        ) && ! str_starts_with($endpoint, '/dev/udp/');
    }

    /** @phpstan-assert-if-true =null $endpoint */
    private function hasUnknownFileTarget(string|null $endpoint, Redirect $redirect): bool
    {
        return $endpoint === null && $this->touchesFiles($redirect);
    }

    /** @phpstan-assert-if-true !=null $endpoint */
    private function hasUnknownDevice(string|null $endpoint = null): bool
    {
        return $endpoint !== null && $this->isUnknownDevice($endpoint);
    }

    /** @phpstan-assert-if-false !=null $endpoint */
    private function needsNoFileFact(string|null $endpoint, Redirect $redirect): bool
    {
        return $endpoint === null
            || ! $this->touchesFiles($redirect)
            || $this->isHarmless($endpoint)
            || $this->isUnknownDevice($endpoint);
    }

    private function isNetworkDevice(string $endpoint): bool
    {
        return str_starts_with($endpoint, '/dev/tcp/') || str_starts_with($endpoint, '/dev/udp/');
    }

    /** @phpstan-assert-if-true HereDocument $redirect->target */
    private function hasHereDocument(Redirect $redirect): bool
    {
        return $redirect->target instanceof HereDocument;
    }
}
