import { onMounted, ref, watch, type Ref } from "vue";
import { keepStored, readStored } from "@shared/browserStorage";

/**
 * A number kept in the browser under the key, such as a width, so the viewer finds it again; read once mounted, and the
 * first value until then or when no number is stored.
 */
export function useStoredNumber<First extends number | null>(key: string, firstValue: First): Ref<number | First> {
    const value = ref(firstValue) as Ref<number | First>;

    onMounted(() => {
        const stored = Number.parseFloat(readStored("local", key) ?? "");

        if (Number.isFinite(stored)) value.value = stored;
    });

    watch(value, (changed) => keepStored("local", key, String(changed)));

    return value;
}
