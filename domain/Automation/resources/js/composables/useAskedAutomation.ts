import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, watch } from "vue";
import { show as sentenceRoute } from "@generated/routes/automation_sentences";
import type { AutomationOfferData, SentenceReadingData } from "@generated/types/automation";
import { useDelayedWork } from "@shared/useDelayedWork";
import { viewerZone } from "../timeZones";

/**
 * The milliseconds somebody stops typing before the sentence is read.
 */
export const READ_PAUSE = 300;

/**
 * Whether the words ask for an automation, as the server reads them. Only words that start like such a sentence are
 * sent, so an ordinary message asks nothing.
 */
export function useAskedAutomation(words: () => string, offer: () => AutomationOfferData) {
    const isAsked = ref(false);
    const request = useHttp<Record<string, never>, SentenceReadingData>({});
    const reading = useDelayedWork(read, READ_PAUSE);
    let newest = 0;

    async function read(): Promise<void> {
        const requestNumber = ++newest;

        request.cancel();

        const output = await request
            .transform(() => ({ place: offer().place, sentence: words(), timezone: viewerZone() }))
            .post(sentenceRoute().url)
            .catch(() => null);

        if (requestNumber === newest) isAsked.value = output?.asksForAutomation ?? false;
    }

    function startsLikeOne(): boolean {
        const [first] = words().trim().split(" ", 1);

        return offer().openings.includes(first.toLowerCase());
    }

    watch(
        words,
        () => {
            newest++;
            isAsked.value = false;

            if (startsLikeOne()) reading.askFor();
        },
        { immediate: true },
    );

    onBeforeUnmount(() => request.cancel());

    return { isAsked };
}
