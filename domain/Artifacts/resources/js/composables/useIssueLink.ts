import { router } from "@inertiajs/vue3";
import { computed, ref, shallowRef, type ComputedRef, type Ref } from "vue";
import type { ArtifactLinkReceiptData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/** What a person approved: the reviewed copy, the address it goes to, how long it opens and what the page showed. */
export type LinkApproval = {
    href: string;
    releaseId: string;
    manifestHash: string;
    origin: string;
    generation: number;
    lifetime: number;
};

type Asked = { approval: LinkApproval; secret: string; digest: string; operationId: string; isResent?: boolean };

export type IssueStatus = "idle" | "sending" | "unconfirmed" | "refused";

/**
 * Makes the link of an artifact. The secret is made here and only its digest is sent; the link is held in memory alone,
 * until the page is left or the link changes.
 */
export function useIssueLink(): {
    status: Ref<IssueStatus>;
    refusal: Ref<string>;
    link: ComputedRef<string | null>;
    create: (approval: LinkApproval) => Promise<string | null>;
    retry: () => Promise<string | null>;
    forgetAfter: (generation: number) => void;
} {
    const status = ref<IssueStatus>("idle");
    const refusal = ref("");
    const made = shallowRef<{ link: string; generation: number } | null>(null);
    let asked: Asked | null = null;

    async function create(approval: LinkApproval): Promise<string | null> {
        if (!canMakeSecrets()) {
            refuse(translate("artifacts.frontend.review.https"));

            return null;
        }

        status.value = "sending";

        const secret = newSecret();

        asked = { approval, secret, digest: await digestOf(secret), operationId: crypto.randomUUID() };

        return send(asked);
    }

    /** Sends the same request again, which the journal answers with the same receipt when it already made the link. */
    async function retry(): Promise<string | null> {
        return asked ? send(asked) : null;
    }

    function send(request: Asked): Promise<string | null> {
        const { approval, digest, operationId } = request;
        const { href, releaseId, manifestHash, generation, lifetime } = approval;

        status.value = "sending";

        return new Promise((resolve) => {
            const unconfirmed = (): false => {
                status.value = "unconfirmed";
                resolve(null);

                return false;
            };

            router.post(
                href,
                { releaseId, manifestHash, secretDigest: digest, lifetime, generation, operationId },
                {
                    preserveState: true,
                    preserveScroll: true,
                    onSuccess: (page) => resolve(take(request, page.flash)),
                    onError: (errors) => {
                        refuse(Object.values(errors)[0]);
                        resolve(null);
                    },
                    onHttpException: unconfirmed,
                    onNetworkError: unconfirmed,
                },
            );
        });
    }

    /**
     * Forms the link only from the receipt of this very request, at the address that was approved. An answer without one,
     * as when another reload took it, is asked once more: the journal gives the same receipt again.
     */
    function take(request: Asked, flash: Record<string, unknown>): Promise<string | null> | string | null {
        const { approval, secret, operationId } = request;
        const receipt = flash.artifactLink as ArtifactLinkReceiptData | undefined;

        if (receipt === undefined) return askAgain(request);

        const isOurs =
            receipt.operationId === operationId &&
            receipt.generation === approval.generation + 1 &&
            receipt.origin === approval.origin;

        if (!isOurs) {
            refuse(translate("artifacts.frontend.review.changed"));

            return null;
        }

        asked = null;
        status.value = "idle";
        made.value = { link: `${receipt.origin}/view#${secret}`, generation: receipt.generation };

        return made.value.link;
    }

    function askAgain(request: Asked): Promise<string | null> | null {
        if (request.isResent) {
            status.value = "unconfirmed";

            return null;
        }

        request.isResent = true;

        return send(request);
    }

    function refuse(message: string): void {
        asked = null;
        status.value = "refused";
        refusal.value = message;
    }

    /** Lets go of a link another change has replaced or ended. */
    function forgetAfter(generation: number): void {
        if (made.value && generation > made.value.generation) made.value = null;
    }

    return { status, refusal, link: computed(() => made.value?.link ?? null), create, retry, forgetAfter };
}

/** Whether this page may make a secret nobody can guess and take its digest: only a secure one can. */
function canMakeSecrets(): boolean {
    return window.isSecureContext && typeof crypto?.subtle?.digest === "function";
}

/** 32 random bytes as 43 characters of base64url. */
function newSecret(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(32));

    return btoa(String.fromCharCode(...bytes))
        .replaceAll("+", "-")
        .replaceAll("/", "_")
        .replaceAll("=", "");
}

async function digestOf(secret: string): Promise<string> {
    const digest = await crypto.subtle.digest("SHA-256", new TextEncoder().encode(secret));

    return Array.from(new Uint8Array(digest), (byte) => byte.toString(16).padStart(2, "0")).join("");
}
