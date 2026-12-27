import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { compile } from "@generated/routes/scripts";
import type { ScriptCompilationData } from "@generated/types/scripts";
import { useDelayedWork } from "@shared/useDelayedWork";

const CHECK_AFTER_MS = 600;

type ScriptCheckOptions = {
    given: () => ScriptCompilationData;
    text: () => string;
    onCheck: () => void;
};

/**
 * The server's check of a script while it is typed, which runs a moment after the last change. What the page was given
 * counts until the first one is back.
 */
export function useScriptCheck({ given, text, onCheck }: ScriptCheckOptions) {
    const checked = ref<ScriptCompilationData | null>(null);
    const checking = useDelayedWork(() => check(), CHECK_AFTER_MS);
    const compilation = computed(() => checked.value ?? given());
    const problems = computed(() => compilation.value.problems);

    function check(onSuccess: () => void = () => {}): void {
        checking.drop();
        onCheck();

        useForm({ text: text() }).post(compile.url(), {
            preserveScroll: true,
            preserveState: true,
            only: [],
            onSuccess: (page) => {
                checked.value = page.flash.scriptCompilation as ScriptCompilationData;
                onSuccess();
            },
        });
    }

    /** Goes back to what the page was given, once that holds the checked text. */
    function forget(): void {
        checked.value = null;
    }

    return { compilation, problems, check, checkSoon: checking.askFor, isWaiting: checking.isWaiting, forget };
}
