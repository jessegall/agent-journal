import { onBeforeUnmount, onMounted, readonly, ref, type Ref } from "vue";

const TICK_MILLISECONDS = 30_000;

/** The time of now, kept current twice a minute while the component stands on the page. */
export function useNow(): Readonly<Ref<Date>> {
    const now = ref(new Date());
    let timer: number | undefined;

    onMounted(() => (timer = window.setInterval(() => (now.value = new Date()), TICK_MILLISECONDS)));
    onBeforeUnmount(() => window.clearInterval(timer));

    return readonly(now) as Readonly<Ref<Date>>;
}
