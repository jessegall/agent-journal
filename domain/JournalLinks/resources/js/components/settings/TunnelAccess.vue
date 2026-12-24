<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import SettingItem from "@components/display/SettingItem.vue";
import Field from "@components/form/Field.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import type { TunnelAccessData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";

/**
 * What the chosen tunnel is opened with: its server where it has one, and its key, typed or a saved secret. Enter or
 * leaving a field saves it. A key is never shown again: the empty field shows that one is saved.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    access: TunnelAccessData;
}>();

const FIELD = "w-full @2xl/page:w-60";

// ----------[ State ]----------

const server = useForm({
    server: props.access.server ?? "",
});

const key = useForm({
    key: "",
    secret: "",
});

// ----------[ Computed ]----------

const placeholder = computed(() =>
    props.access.hasKey && !props.access.isRefused ? translate("journal-links.frontend.address.key_saved") : undefined,
);

const refusal = computed(() =>
    props.access.isRefused
        ? translate("journal-links.frontend.address.key_refused", { service: props.access.service })
        : undefined,
);

const keyError = computed(() => key.errors.key ?? refusal.value);

// ----------[ Methods ]----------

function saveServer(): void {
    if (server.processing || server.server.trim() === "" || server.server === props.access.server) return;

    server.post(props.access.href, { preserveScroll: true });
}

function saveKey(): void {
    if (key.processing || (key.key.trim() === "" && key.secret === "")) return;

    key.post(props.access.href, { preserveScroll: true, onFinish: () => key.reset() });
}

function chooseSecret(chosen: { token: string }): void {
    key.key = "";
    key.secret = chosen.token;

    saveKey();
}
</script>

<template>
    <template v-if="access.hasServer">
        <SettingItem
            :title="translate('journal-links.frontend.address.server')"
            :hint="translate('journal-links.frontend.address.server_hint', { service: access.service })"
            stacks
        >
            <Field
                v-model="server.server"
                :class="FIELD"
                :label="translate('journal-links.frontend.address.server')"
                :error="server.errors.server"
                is-label-hidden
                data-tunnel-server
                @submit="saveServer"
                @focusout="saveServer"
            />
        </SettingItem>
    </template>
    <SettingItem :title="translate('journal-links.frontend.address.key')" :hint="access.keyHint" stacks>
        <Field
            v-model="key.key"
            :class="FIELD"
            :label="translate('journal-links.frontend.address.key')"
            :placeholder="placeholder"
            :error="keyError"
            secret
            is-label-hidden
            data-tunnel-key
            @submit="saveKey"
            @focusout="saveKey"
        >
            <template v-if="access.picker" #end>
                <PageComponent :named="access.picker" @choose="chooseSecret" />
            </template>
        </Field>
    </SettingItem>
</template>
