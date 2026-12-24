import { useForm } from "@inertiajs/vue3";
import { onBeforeUnmount, watch } from "vue";
import type { ChatAgentChoicesData } from "@generated/types/chat";
import { useConversationHost } from "../conversationHost";

const SAVE_DELAY = 300;

/**
 * What the agent of an open chat runs on, saved for its next turn a moment after the last choice.
 */
export function useAgentChoices(choices: () => ChatAgentChoicesData) {
    const { isWindow, nameOf } = useConversationHost();
    const values = useForm(savedValues());
    let saving: number | undefined;

    watch(choices, takeSaved);
    onBeforeUnmount(() => window.clearTimeout(saving));

    function savedValues() {
        const { account, model, effort } = choices();

        return { account, model, effort };
    }

    /** What the server has counts again, unless a choice is still on its way. */
    function takeSaved(): void {
        if (saving === undefined && !values.processing) Object.assign(values, savedValues());
    }

    function chooseModel(account: string, model: string): void {
        values.account = account;
        values.model = model;
        saveSoon();
    }

    function chooseEffort(effort: string): void {
        values.effort = effort;
        saveSoon();
    }

    function saveSoon(): void {
        window.clearTimeout(saving);
        saving = window.setTimeout(save, SAVE_DELAY);
    }

    function save(): void {
        saving = undefined;

        values.post(choices().saveHref, {
            only: [nameOf("agentBar"), nameOf("agentMenu"), nameOf("agentUsage")],
            async: isWindow,
            preserveScroll: true,
            preserveState: true,
            onError: () => Object.assign(values, savedValues()),
        });
    }

    return { values, chooseModel, chooseEffort };
}
