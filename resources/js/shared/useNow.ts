import { onBeforeUnmount, onMounted, readonly, ref, type Ref } from "vue";

const TICK_MILLISECONDS = 30_000;

/** A clock that every place with the same tick shares, and that stands still while there is none. */
interface Clock {
    now: Ref<Date>;
    places: number;
    timer: number | undefined;
}

const clocks = new Map<number, Clock>();

/** The time of now, kept current twice a minute, or as often as given, while the component stands on the page. */
export function useNow(tick = TICK_MILLISECONDS): Readonly<Ref<Date>> {
    const clock = clockOf(tick);

    setClock();
    onMounted(start);
    onBeforeUnmount(stop);

    function setClock(): void {
        clock.now.value = new Date();
    }

    function start(): void {
        clock.places += 1;
        clock.timer ??= window.setInterval(setClock, tick);
    }

    function stop(): void {
        clock.places -= 1;

        if (clock.places > 0) return;

        window.clearInterval(clock.timer);
        clock.timer = undefined;
    }

    return readonly(clock.now) as Readonly<Ref<Date>>;
}

function clockOf(tick: number): Clock {
    const clock = clocks.get(tick) ?? { now: ref(new Date()), places: 0, timer: undefined };

    clocks.set(tick, clock);

    return clock;
}
