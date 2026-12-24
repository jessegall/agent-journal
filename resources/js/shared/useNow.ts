import { onBeforeUnmount, onMounted, readonly, ref, type Ref } from "vue";

const TICK_MILLISECONDS = 30_000;

/** The time of now, kept current twice a minute, or as often as given, while the component stands on the page. */
export function useNow(tick = TICK_MILLISECONDS): Readonly<Ref<Date>> {
    const now = ref(new Date());
    let timer: number | undefined;

    onMounted(() => (timer = window.setInterval(() => (now.value = new Date()), tick)));
    onBeforeUnmount(() => window.clearInterval(timer));

    return readonly(now) as Readonly<Ref<Date>>;
}
