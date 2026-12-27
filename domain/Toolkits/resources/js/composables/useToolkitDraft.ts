import { useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { translate } from "@shared/translate";
import { useDelayedWork } from "@shared/useDelayedWork";
import { useDialog } from "@shared/useDialog";
import type { CreateToolkitDialog, ToolkitEditorData } from "@generated/types/toolkits";

const REVIEW_DELAY = 250;

type ToolkitDraftOptions = {
    content: () => CreateToolkitDialog | undefined;
    onSaved: () => void;
};

/**
 * A toolkit while it is filled in: its name, what goes in it, and the server's review of both, without which it cannot be
 * saved.
 */
export function useToolkitDraft({ content, onSaved }: ToolkitDraftOptions) {
    const page = usePage();
    const { reload } = useDialog();
    const name = ref("");
    const chosen = ref<string[]>([]);
    const madePins = ref<string[]>([]);
    const isSaving = ref(false);
    const editor = computed(() => content()?.editor);
    const requested = computed(() => [name.value.trim(), ...chosen.value].join(" "));
    const review = computed(() => (content()?.review?.requested === requested.value ? content()?.review : undefined));
    const problem = computed(() => review.value?.problem || Object.values(page.props.errors)[0] || "");
    const line = computed(() => problem.value || summaryOf(review.value?.commands ?? []));
    const reviewing = useDelayedWork(requestReview, REVIEW_DELAY);

    watch(editor, fill, { once: true });
    watch(requested, () => reviewing.askFor());

    function summaryOf(given: readonly string[]): string {
        if (chosen.value.length === 0) return translate("toolkits.frontend.editor.choose");

        const commands = given.join(", ");

        return commands && translate("toolkits.frontend.editor.gives", { commands });
    }

    function fill(given: ToolkitEditorData | undefined): void {
        name.value = given?.name ?? "";
        chosen.value = [...(given?.held ?? [])];
    }

    function requestReview(): void {
        reload({ only: ["review"], data: { named: name.value.trim(), picks: chosen.value } });
    }

    /** Puts a tool that was just made in the toolkit, and reads the list that holds it. */
    function holdMade(pin: string): void {
        chosen.value = [...chosen.value, pin];
        madePins.value = [...madePins.value, pin];
        reload({ only: ["editor"] });
    }

    function save(): void {
        if (!editor.value || !review.value?.preview) return;

        const values = {
            name: name.value.trim(),
            version: editor.value.version,
            contents: chosen.value,
            preview: review.value.preview,
        };

        useForm(values).post(editor.value.saveHref, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (isSaving.value = true),
            onSuccess: onSaved,
            onFinish: () => (isSaving.value = false),
        });
    }

    return { name, chosen, madePins, editor, review, problem, line, isSaving, holdMade, save };
}
