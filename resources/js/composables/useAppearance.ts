import { onMounted, onUnmounted, ref } from "vue";
import { keepStored, readStored } from "@/composables/browserStorage";

export type Appearance = "light" | "dark" | "system";

const STORAGE_KEY = "appearance";
const appearance = ref<Appearance>("system");

/**
 * Light, dark or following the system (the default, choice 23). It touches the browser only once mounted, so server
 * rendering never reads window or localStorage.
 */
export function useAppearance() {
    let preference: MediaQueryList | undefined;

    function prefersDark(): boolean {
        return window.matchMedia("(prefers-color-scheme: dark)").matches;
    }

    function apply(value: Appearance): void {
        const isDark = value === "dark" || (value === "system" && prefersDark());

        document.documentElement.classList.toggle("dark", isDark);
    }

    function update(value: Appearance): void {
        appearance.value = value;
        keepStored("local", STORAGE_KEY, value);
        apply(value);
    }

    onMounted(() => {
        const stored = readStored("local", STORAGE_KEY);

        appearance.value = stored === "light" || stored === "dark" ? stored : "system";
        apply(appearance.value);
        preference = window.matchMedia("(prefers-color-scheme: dark)");
        preference.addEventListener("change", applyPreference);
    });
    onUnmounted(() => preference?.removeEventListener("change", applyPreference));

    function applyPreference(): void {
        apply(appearance.value);
    }

    return { appearance, update };
}
