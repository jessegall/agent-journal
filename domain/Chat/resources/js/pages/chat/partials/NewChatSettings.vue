<script setup lang="ts">
import { computed } from "vue";
import SettingItem from "@components/display/SettingItem.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import type { ChatNewPage } from "@generated/types/chat";

/**
 * The settings of a new chat in one card: its name, the profile of its agent, and the choice of what that agent runs on in the
 * slot.
 */

// ----------[ Types ]----------

type ChosenSettings = {
    label: string;
    profile: string;
    processing: boolean;
};

// ----------[ Setup ]----------

const props = defineProps<{
    form: Required<ChatNewPage>["form"];
    values: ChosenSettings;
    nameNote?: string | null;
}>();

const emit = defineEmits<{
    rename: [name: string];
    chooseProfile: [profile: string | null];
}>();

// ----------[ Computed ]----------

const profileOptions = computed(() => [
    { value: "", label: props.form.noProfileLabel },
    ...props.form.profiles.map((choice) => ({ value: choice.value, label: choice.label })),
]);
</script>

<template>
    <div class="rounded-card border border-border-2 bg-bg" data-new-chat-row="profile">
        <SettingItem
            v-slot="{ titleId }"
            compact
            width="medium"
            :title="form.nameLabel"
            class="px-3 py-2.5"
            data-new-chat-row="name"
        >
            <div class="flex flex-col">
                <Input
                    :model-value="values.label"
                    :maxlength="120"
                    :placeholder="form.namePlaceholder"
                    :disabled="values.processing"
                    :aria-labelledby="titleId"
                    data-new-chat-title
                    @update:model-value="emit('rename', $event)"
                />
                <template v-if="nameNote">
                    <p class="m-0 mt-1.5 text-small text-text-3" data-new-chat-name-note>{{ nameNote }}</p>
                </template>
            </div>
        </SettingItem>
        <SettingItem
            v-slot="{ titleId }"
            compact
            width="medium"
            :title="form.profileLabel"
            class="border-t border-line px-3 py-2.5"
        >
            <Select
                :model-value="values.profile"
                :options="profileOptions"
                :placeholder="form.noProfileLabel"
                :disabled="values.processing"
                :aria-labelledby="titleId"
                data-new-chat-profile
                @update:model-value="emit('chooseProfile', $event)"
            />
        </SettingItem>
        <div class="border-t border-line px-3">
            <slot />
        </div>
    </div>
</template>
