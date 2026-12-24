<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuLoadingItems from "@components/menu/MenuLoadingItems.vue";
import MenuPanel from "@components/menu/MenuPanel.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import type { SecretChoiceData } from "@generated/types/secrets";
import { translate } from "@shared/translate";
import NewSecretFields from "../form/NewSecretFields.vue";

/**
 * The user's secrets by name to choose one of, and a new one, opened from the button in its trigger. With a key that was
 * found already it opens on the new one, which takes that key as its value.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        foundKey?: string | null;
        side?: "below" | "above";
        align?: "left" | "right";
        raised?: boolean;
        sheetOnPhone?: boolean;
    }>(),
    {
        foundKey: null,
        side: "below",
        align: "left",
    },
);

const emit = defineEmits<{
    choose: [secret: SecretChoiceData];
}>();

const open = defineModel<boolean>("open", { default: false });

// ----------[ State ]----------

const isAdding = ref(false);

// ----------[ Composables ]----------

const page = usePage<{ secretChoices?: SecretChoiceData[] }>();

// ----------[ Computed ]----------

const choices = computed(() => page.props.secretChoices);
const isFormShown = computed(() => isAdding.value || props.foundKey !== null);

// ----------[ Watchers ]----------

watch(open, (isOpen) => {
    isAdding.value = false;
    if (isOpen) readChoices();
});

// ----------[ Methods ]----------

function readChoices(): void {
    router.reload({ only: ["secretChoices"], preserveErrors: true });
}

function choose(secret: SecretChoiceData): void {
    open.value = false;
    emit("choose", secret);
}
</script>

<template>
    <Popover
        v-model:open="open"
        :label="label"
        :side="side"
        :align="align"
        :raised="raised"
        :sheet-on-phone="sheetOnPhone"
        :width="isFormShown ? 280 : undefined"
    >
        <template #trigger="{ toggle }"><slot name="trigger" :toggle="toggle" /></template>
        <template v-if="isFormShown">
            <NewSecretFields :found-key="foundKey" @saved="choose" @cancel="open = false" />
        </template>
        <template v-else>
            <MenuPanel :label="label" data-secret-choices>
                <template v-if="choices === undefined">
                    <MenuLoadingItems :label="label" />
                </template>
                <template v-else>
                    <template v-for="choice in choices" :key="choice.token">
                        <MenuItem data-secret-choice @click="choose(choice)">{{ choice.name }}</MenuItem>
                    </template>
                    <template v-if="choices.length > 0">
                        <MenuSeparator />
                    </template>
                    <MenuItem data-new-secret @click="isAdding = true">
                        {{ translate("secrets.frontend.menu.new_secret") }}
                    </MenuItem>
                </template>
            </MenuPanel>
        </template>
    </Popover>
</template>
