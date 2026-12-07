import type { ScriptTraceStep } from "@generated/types/scripts";
import { computed, onScopeDispose, ref, watch, type Ref } from "vue";

const stepDuration = 650;

export function useScriptPlayback(trace: Ref<ScriptTraceStep[]>) {
    const position = ref(0);
    const playing = ref(false);
    let timer: ReturnType<typeof setInterval> | undefined;
    const frame = computed(() => trace.value[position.value]);
    const path = computed(() => trace.value.slice(0, position.value + 1));
    const atEnd = computed(() => position.value >= trace.value.length - 1);

    function pause() {
        clearInterval(timer);
        timer = undefined;
        playing.value = false;
    }

    function advance() {
        if (!atEnd.value) position.value++;
        if (atEnd.value) pause();
    }

    function play() {
        pause();
        if (atEnd.value) position.value = 0;
        if (atEnd.value) return;
        playing.value = true;
        timer = setInterval(advance, stepDuration);
    }

    watch(trace, () => {
        pause();
        position.value = 0;
    });

    onScopeDispose(pause);

    return { position, frame, path, playing, atEnd, advance, pause, play };
}
