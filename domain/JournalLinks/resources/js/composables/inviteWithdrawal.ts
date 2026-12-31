import { useForm } from "@inertiajs/vue3";
import { ref, type Ref } from "vue";
import type { JournalInviteItemData } from "@generated/types/journallinks";

/** Takes an open invite back, and says which one is on its way. */
export function useInviteWithdrawal(): {
    withdrawing: Ref<string | null>;
    withdraw: (invite: JournalInviteItemData) => void;
} {
    const withdrawing = ref<string | null>(null);
    const withdrawal = useForm({});

    function withdraw(invite: JournalInviteItemData): void {
        withdrawing.value = invite.id;

        withdrawal.post(invite.withdrawHref, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => (withdrawing.value = null),
        });
    }

    return { withdrawing, withdraw };
}
