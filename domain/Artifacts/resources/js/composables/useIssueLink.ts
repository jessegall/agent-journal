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
    withPassword: boolean;
};

/** Stores one request to create a link and whether it has been sent again. */
class LinkRequest {
    private isResent = false;

    constructor(
        readonly approval: LinkApproval,
        readonly secret: string,
        readonly digest: string,
        readonly operationId: string,
        readonly password: ChosenPassword | null,
    ) {}

    /** Marks this request as resent once. */
    resend(): boolean {
        if (this.isResent) {
            return false;
        }

        this.isResent = true;

        return true;
    }

    /** Whether the receipt is the one of this request, at the address that was approved. */
    isAnsweredBy(receipt: ArtifactLinkReceiptData): boolean {
        return (
            receipt.operationId === this.operationId &&
            receipt.generation === this.approval.generation + 1 &&
            receipt.origin === this.approval.origin &&
            receipt.asksPassword === (this.password !== null)
        );
    }
}

/** A password the journal made, and the digest it sends in place of it. */
type ChosenPassword = { text: string; digest: string };

/** Letters and digits that are not mistaken for one another when typed over. */
const PASSWORD_LETTERS = "abcdefghjkmnpqrstuvwxyz23456789";

export type IssueStatus = "idle" | "sending" | "unconfirmed" | "refused";

/**
 * Makes the link of an artifact. The secret is made here and sent to be sealed, so the link can be shown again; the
 * made link is held in memory, until the page is left or the link changes. A password is made here too, and only what it gives twice over is sent.
 */
export function useIssueLink(): {
    status: Ref<IssueStatus>;
    refusal: Ref<string>;
    link: ComputedRef<string | null>;
    password: ComputedRef<string | null>;
    create: (approval: LinkApproval) => Promise<string | null>;
    retry: () => Promise<string | null>;
    forgetAfter: (generation: number) => void;
} {
    const status = ref<IssueStatus>("idle");
    const refusal = ref("");
    const made = shallowRef<{ link: string; password: string | null; generation: number } | null>(null);
    let asked: LinkRequest | null = null;

    async function create(approval: LinkApproval): Promise<string | null> {
        if (!canMakeSecrets()) {
            refuse(translate("artifacts.frontend.review.https"));

            return null;
        }

        status.value = "sending";

        const secret = newSecret();

        const password = approval.withPassword ? await choosePassword(secret) : null;

        asked = new LinkRequest(approval, secret, await digestOf(secret), crypto.randomUUID(), password);

        return send(asked);
    }

    /** Sends the same request again, which the journal answers with the same receipt when it already made the link. */
    async function retry(): Promise<string | null> {
        return asked ? send(asked) : null;
    }

    function send(request: LinkRequest): Promise<string | null> {
        const { approval, secret, digest, operationId, password } = request;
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
                {
                    releaseId,
                    manifestHash,
                    secret,
                    secretDigest: digest,
                    lifetime,
                    generation,
                    operationId,
                    ...(password && { passwordDigest: password.digest }),
                },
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
    function take(request: LinkRequest, flash: Record<string, unknown>): Promise<string | null> | string | null {
        const { secret } = request;
        const receipt = flash.artifactLink as ArtifactLinkReceiptData | undefined;

        if (receipt === undefined) return askAgain(request);

        if (!request.isAnsweredBy(receipt)) {
            refuse(translate("artifacts.frontend.review.changed"));

            return null;
        }

        asked = null;
        status.value = "idle";
        made.value = {
            link: `${receipt.origin}/view#${secret}`,
            password: request.password?.text ?? null,
            generation: receipt.generation,
        };

        return made.value.link;
    }

    function askAgain(request: LinkRequest): Promise<string | null> | null {
        if (!request.resend()) {
            status.value = "unconfirmed";

            return null;
        }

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

    return {
        status,
        refusal,
        link: computed(() => made.value?.link ?? null),
        password: computed(() => made.value?.password ?? null),
        create,
        retry,
        forgetAfter,
    };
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

/** 12 letters, each as likely as the others: a byte past the last whole run of the letters is drawn again. */
function newPassword(): string {
    const usable = 256 - (256 % PASSWORD_LETTERS.length);
    let password = "";

    while (password.length < 12) {
        const [byte] = crypto.getRandomValues(new Uint8Array(1));

        if (byte < usable) password += PASSWORD_LETTERS[byte % PASSWORD_LETTERS.length];
    }

    return password;
}

/** A new password with its digest: the visitor's page works out the same from what is typed there. */
async function choosePassword(secret: string): Promise<ChosenPassword> {
    const text = newPassword();
    const words = new TextEncoder();
    const material = await crypto.subtle.importKey("raw", words.encode(text), "PBKDF2", false, ["deriveBits"]);
    const slow = { name: "PBKDF2", hash: "SHA-256", salt: words.encode(secret), iterations: 600000 };
    const key = hexOf(await crypto.subtle.deriveBits(slow, material, 256));

    return { text, digest: await digestOf(key) };
}

function hexOf(bytes: ArrayBuffer): string {
    return Array.from(new Uint8Array(bytes), (byte) => byte.toString(16).padStart(2, "0")).join("");
}

async function digestOf(secret: string): Promise<string> {
    const digest = await crypto.subtle.digest("SHA-256", new TextEncoder().encode(secret));

    return hexOf(digest);
}
