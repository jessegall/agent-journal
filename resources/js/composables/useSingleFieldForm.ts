import { useForm } from "@inertiajs/vue3";

/**
 * A form of one value, sent to the address; a secret is cleared when it is refused.
 */
export function useSingleFieldForm(name: string, value: string, address: string, isSecret: boolean) {
    const form = useForm({
        [name]: value,
    });

    function clearSecret(): void {
        if (isSecret) {
            form.reset(name);
        }
    }

    function send(): void {
        form.post(address, { onError: clearSecret });
    }

    return { form, send };
}
