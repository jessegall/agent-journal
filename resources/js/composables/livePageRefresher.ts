const SILENCE_MS = 30_000;
const KEY_AGE_MS = 60_000;

/** Tracks when held live props last had an authoritative snapshot. */
export class LivePageRefresher {
    private readonly readAt = new Map<string, number>();
    private readonly awaiting = new Set<string>();
    private lastEvent = 0;
    private lastRead = 0;
    private timer: ReturnType<typeof setTimeout> | undefined;
    private visible = false;

    constructor(private readonly request: (props: string[]) => void) {}

    enter(props: string[]): void {
        const now = Date.now();
        this.readAt.clear();
        this.awaiting.clear();
        props.forEach((key) => this.readAt.set(key, now));
        this.lastEvent = now;
        this.lastRead = now;
        this.arm();
    }

    hold(props: string[]): void {
        const held = new Set(props);
        const now = Date.now();

        for (const key of this.readAt.keys()) {
            if (held.has(key)) {
                continue;
            }

            this.readAt.delete(key);
            this.awaiting.delete(key);
        }

        for (const key of held) {
            if (this.readAt.has(key)) {
                continue;
            }

            this.readAt.set(key, now);
        }

        this.arm();
    }

    notice(props: string[]): void {
        if (props.some((key) => this.readAt.has(key))) {
            this.lastEvent = Date.now();
            this.arm();
        }
    }

    applied(props: string[]): void {
        const now = Date.now();

        for (const key of props) {
            if (!this.readAt.has(key)) {
                continue;
            }

            this.readAt.set(key, now);
            this.awaiting.delete(key);
            this.lastRead = now;
        }

        this.arm();
    }

    start(): void {
        this.visible = true;
        this.arm();
    }

    hide(): void {
        this.visible = false;
        clearTimeout(this.timer);
    }

    show(): void {
        if (this.visible) {
            return;
        }

        this.visible = true;
        this.send([...this.readAt.keys()]);
        this.arm();
    }

    private arm(): void {
        clearTimeout(this.timer);

        if (!this.visible) {
            return;
        }

        const ready = [...this.readAt].filter(([key]) => !this.awaiting.has(key));

        if (ready.length === 0) {
            return;
        }

        const quietAt = Math.max(this.lastEvent, this.lastRead) + SILENCE_MS;
        const oldest = Math.min(...ready.map(([, at]) => at));
        const deadline = Math.min(quietAt, oldest + KEY_AGE_MS);
        this.timer = setTimeout(() => this.readDue(), Math.max(0, deadline - Date.now()));
    }

    private readDue(): void {
        const now = Date.now();
        const isQuiet = now - Math.max(this.lastEvent, this.lastRead) >= SILENCE_MS;
        const due = [...this.readAt]
            .filter(([key, at]) => !this.awaiting.has(key) && (isQuiet || now - at >= KEY_AGE_MS))
            .map(([key]) => key);

        this.send(due);
        this.arm();
    }

    private send(props: string[]): void {
        if (props.length === 0) {
            return;
        }

        props.forEach((key) => this.awaiting.add(key));
        this.request(props);
    }
}
