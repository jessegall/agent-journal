import { useForm } from "@inertiajs/vue3";
import { watch } from "vue";
import type { ChatAgentChoicesData } from "@generated/types/chat";
import { useDelayedWork } from "@shared/useDelayedWork";
import { useConversationHost } from "../conversationHost";

const SAVE_DELAY = 300;

/**
 * What the agent of an open chat runs on, saved for its next turn a moment after the last choice. One save goes at a time,
 * so the last choice is always the one that stays.
 */
export function useAgentChoices(choices: () => ChatAgentChoicesData) {
    const { nameOf } = useConversationHost();
    const values = useForm(savedValues());
    const saving = useDelayedWork(save, SAVE_DELAY);

    let hasNewer = false;

    watch(choices, takeSaved);

    function savedValues() {
        const { account, model, effort } = choices();

        return { account, model, effort };
    }

    /** What the server has counts again, unless a choice is still on its way. */
    function takeSaved(): void {
        if (!saving.isWaiting() && !values.processing) Object.assign(values, savedValues());
    }

    function chooseModel(account: string, model: string): void {
        values.account = account;
        values.model = model;
        saving.askFor();
    }

    function chooseEffort(effort: string): void {
        values.effort = effort;
        saving.askFor();
    }

    function save(): void {
        if (values.processing) {
            hasNewer = true;

            return;
        }

        values.post(choices().saveHref, {
            only: [nameOf("agentBar"), nameOf("agentMenu"), nameOf("agentUsage")],
            async: true,
            preserveScroll: true,
            preserveState: true,
            onError: goBack,
            onFinish: saveNewer,
        });
    }

    function goBack(): void {
        if (!hasNewer) Object.assign(values, savedValues());
    }

    function saveNewer(): void {
        if (!hasNewer) return;

        hasNewer = false;
        save();
    }

    return { values, chooseModel, chooseEffort };
}
