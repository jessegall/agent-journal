<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\RedirectTarget;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Parsing\Dto\Redirect;
use App\Engine\Shell\Parsing\Enums\RedirectType;

/**
 * Says what a redirect does to files and devices: the actions it adds to its line and why it is not known when it
 * is not.
 */
final readonly class RedirectClassifier
{
    /**
     * Endpoints a redirect may use without touching a file.
     */
    private const array HARMLESS_ENDPOINTS = [
        '/dev/null',
        '/dev/stdin',
        '/dev/stdout',
        '/dev/stderr',
        '-',
    ];

    /**
     * The actions the redirect adds to its line.
     *
     * @param  Redirect  $redirect
     * @return list<Action>
     */
    public function actionsOf(Redirect $redirect): array
    {
        return match ($this->targetOf($redirect)) {
            RedirectTarget::File => $this->fileActionsOf($redirect->type),
            RedirectTarget::NetworkDevice => [Action::Network],
            RedirectTarget::HereText, RedirectTarget::Dynamic, RedirectTarget::Harmless,
            RedirectTarget::UnknownDevice => [],
        };
    }

    /**
     * Why the redirect is not known: a file target only known when the line runs, or a device the journal does not
     * know.
     *
     * @param  Redirect  $redirect
     * @return list<UnresolvedReason>
     */
    public function unresolvedOf(Redirect $redirect): array
    {
        $touchesFiles = $this->fileActionsOf($redirect->type) !== [];

        return match ($this->targetOf($redirect)) {
            RedirectTarget::Dynamic => $touchesFiles ? [UnresolvedReason::DynamicArgument] : [],
            RedirectTarget::UnknownDevice => [UnresolvedReason::UnsupportedSyntax],
            RedirectTarget::HereText, RedirectTarget::Harmless, RedirectTarget::NetworkDevice,
            RedirectTarget::File => [],
        };
    }

    /**
     * What the redirect points at.
     */
    private function targetOf(Redirect $redirect): RedirectTarget
    {
        $isHereText = $redirect->hereDocument->isDefined() || $redirect->type->is(RedirectType::HereString);

        if ($isHereText) {
            return RedirectTarget::HereText;
        }

        $endpoint = $redirect->target->literal();

        if ($endpoint->isEmpty()) {
            return RedirectTarget::Dynamic;
        }

        return $this->targetNamed($endpoint->get());
    }

    /**
     * What a written endpoint is: harmless, a network device, another device or a file.
     */
    private function targetNamed(string $endpoint): RedirectTarget
    {
        $isHarmless = in_array(
            $endpoint,
            self::HARMLESS_ENDPOINTS,
            true,
        ) || preg_match('#^/dev/fd/[0-9]+$#', $endpoint) === 1;

        if ($isHarmless) {
            return RedirectTarget::Harmless;
        }

        $isNetwork = str_starts_with($endpoint, '/dev/tcp/') || str_starts_with($endpoint, '/dev/udp/');

        if ($isNetwork) {
            return RedirectTarget::NetworkDevice;
        }

        if (str_starts_with($endpoint, '/dev/')) {
            return RedirectTarget::UnknownDevice;
        }

        return RedirectTarget::File;
    }

    /**
     * The file actions of a redirect operator.
     *
     * @param  RedirectType  $type
     * @return list<Action>
     */
    private function fileActionsOf(RedirectType $type): array
    {
        return match ($type) {
            RedirectType::Input => [Action::Read],
            RedirectType::Output, RedirectType::Append, RedirectType::Clobber, RedirectType::OutputAndError,
            RedirectType::AppendOutputAndError => [Action::Write],
            RedirectType::ReadWrite => [
                Action::Read,
                Action::Write,
            ],
            RedirectType::DuplicateInput, RedirectType::DuplicateOutput, RedirectType::HereDocument,
            RedirectType::HereDocumentStrippingTabs, RedirectType::HereString => [],
        };
    }
}
