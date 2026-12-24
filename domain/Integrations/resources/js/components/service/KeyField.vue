<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import Field from "@components/form/Field.vue";
import Icon from "@components/icon/Icon.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import { translate } from "@shared/translate";
import type { PageComponentData } from "@generated/types/core";

/**
 * The field of a key: typed and hidden, or a saved one, which stands in it by its name until it is taken away.
 */

// ----------[ Types ]----------

interface SavedKey {
    name: string;
    token: string;
}

// ----------[ Setup ]----------

defineProps<{
    label: string;
    hint?: string;
    error?: string;
    picker: PageComponentData | null;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const value = defineModel<string>({ default: "" });
const saved = defineModel<SavedKey | null>("saved", { default: null });

const REMOVE_LABEL = translate("integrations.frontend.sign_in_form.remove_secret");

// ----------[ Methods ]----------

function choose(chosen: SavedKey): void {
    value.value = "";
    saved.value = chosen;
}
</script>

<template>
    <template v-if="saved">
        <Field v-slot="{ id, describedBy, invalid }" :label="label" :hint="hint" :error="error">
            <div
                :id="id"
                class="input flex items-center px-2"
                role="group"
                :aria-label="label"
                :aria-describedby="describedBy"
                :aria-invalid="invalid"
                data-saved-key
            >
                <span
                    class="inline-flex h-6.5 min-w-0 items-center gap-1.5 rounded-control bg-chip pr-1 pl-2 text-field text-text"
                >
                    <Icon name="lock" :size="12" class="text-text-3" />
                    <span class="truncate">{{ saved.name }}</span>
                    <IconButton
                        icon="close"
                        size="xs"
                        :label="REMOVE_LABEL"
                        data-remove-saved-key
                        @click="saved = null"
                    />
                </span>
            </div>
        </Field>
    </template>
    <template v-else>
        <Field v-model="value" secret :label="label" :hint="hint" :error="error" @submit="emit('submit')">
            <template v-if="picker" #end>
                <PageComponent :named="picker" @choose="choose" />
            </template>
        </Field>
    </template>
</template>
