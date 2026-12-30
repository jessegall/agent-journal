import { useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import type { CreateToolkitDialog } from "@generated/types/toolkits";
import { emptyTool, toolValues, type ToolDraft } from "./toolDraft";
import { useToolReview } from "./toolReview";

type NewToolOptions = {
    content: () => CreateToolkitDialog | undefined;
    onMade: (pin: string) => void;
};

/**
 * A new tool that is made while a toolkit is filled in; nothing is open until open is called. The server names the tool it
 * made by the pin a toolkit holds it with.
 */
export function useNewTool({ content, onMade }: NewToolOptions) {
    const page = usePage();
    const tool = ref<ToolDraft | null>(null);
    const isOpen = ref(false);
    const isAdding = ref(false);
    const editor = computed(() => content()?.tool);
    const { review, isReady } = useToolReview(tool, () => content()?.toolReview, "toolReview");
    const refusal = computed(() => Object.values(page.props.errors)[0] ?? "");
    const line = computed(() => refusal.value || review.value?.line || "");
    const isRefused = computed(() => refusal.value !== "" || review.value?.hasErrors === true);

    function open(): void {
        if (editor.value) tool.value = emptyTool(editor.value);

        isOpen.value = true;
    }

    function close(): void {
        isOpen.value = false;
    }

    function add(): void {
        if (!editor.value || !tool.value) return;

        if (!isReady.value) return;

        useForm(toolValues(tool.value)).post(editor.value.saveHref, {
            only: ["errors"],
            preserveScroll: true,
            preserveState: true,
            onStart: () => (isAdding.value = true),
            onSuccess: ({ flash }) => takeMade(flash.created as string),
            onFinish: () => (isAdding.value = false),
        });
    }

    function takeMade(pin: string): void {
        close();
        onMade(pin);
    }

    return { tool, editor, review, isReady, isOpen, isAdding, line, isRefused, open, close, add };
}
