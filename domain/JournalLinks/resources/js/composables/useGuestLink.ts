import { useForm } from "@inertiajs/vue3";
import { computed, ref, type ComputedRef, type Ref } from "vue";
import type { GuestLinkReceiptData } from "@generated/types/journallinks";
import { canMakeSecrets, digestOf, newSecret } from "@shared/secrets";
import { translate } from "@shared/translate";

/** What a person chose for a guest link. */
export type GuestChoice = { href: string; minutes: number; earlier: boolean };

/** A link that was just made, which only this page holds. */
export type MadeGuestLink = { link: string; minutes: number; earlier: boolean; madeAt: number };

type GuestRequest = GuestChoice & { secret: string; secretDigest: string; operationId: string };

/**
 * Makes a guest link. The secret is made here and only its digest is sent; a request whose answer was lost is sent again
 * as it was, which gives the same link.
 */
export function useGuestLink(): {
    problem: Ref<string>;
    isSending: ComputedRef<boolean>;
    made: Ref<MadeGuestLink | null>;
    create: (choice: GuestChoice) => Promise<void>;
    forget: () => void;
} {
    const problem = ref("");
    const form = useForm({ role: "read", minutes: 0, earlier: false, secretDigest: "", operationId: "" });
    const isSending = computed(() => form.processing);
    const made = ref<MadeGuestLink | null>(null);
    let asked: GuestRequest | null = null;

    async function create(choice: GuestChoice): Promise<void> {
        if (!canMakeSecrets()) {
            problem.value = translate("journal-links.frontend.guest.https");

            return;
        }

        const isSame =
            asked?.href === choice.href && asked.minutes === choice.minutes && asked.earlier === choice.earlier;

        if (!isSame) {
            const secret = newSecret();

            asked = { ...choice, secret, secretDigest: await digestOf(secret), operationId: crypto.randomUUID() };
        }

        send(asked as GuestRequest);
    }

    function send(request: GuestRequest): void {
        const { href, minutes, earlier, secretDigest, operationId } = request;
        const unconfirmed = (): false => {
            problem.value = translate("journal-links.frontend.guest.unconfirmed");

            return false;
        };

        problem.value = "";
        Object.assign(form, { minutes, earlier, secretDigest, operationId });

        form.post(href, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => take(request, page.flash.guestLink as GuestLinkReceiptData | undefined),
            onError: (errors) => (problem.value = Object.values(errors)[0] ?? ""),
            onHttpException: unconfirmed,
            onNetworkError: unconfirmed,
        });
    }

    function take(request: GuestRequest, receipt: GuestLinkReceiptData | undefined): void {
        if (receipt?.operationId !== request.operationId) {
            problem.value = translate("journal-links.frontend.guest.unconfirmed");

            return;
        }

        const link = `${receipt.origin}/guest#${receipt.handle}.read.${receipt.minutes}.${request.secret}`;

        made.value = { link, minutes: receipt.minutes, earlier: request.earlier, madeAt: Date.now() };
        asked = null;
    }

    function forget(): void {
        made.value = null;
        problem.value = "";
    }

    return { problem, isSending, made, create, forget };
}
