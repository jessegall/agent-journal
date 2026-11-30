import { inject, provide } from 'vue';

const slotPath = Symbol('journal.slot.path');

export function provideSlotPath(path: string): void {
    provide(slotPath, path);
}

export function useSlotPath(): string | null {
    return inject<string | null>(slotPath, null);
}
