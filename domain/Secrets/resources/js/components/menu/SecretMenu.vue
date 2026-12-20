<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuLoadingItems from "@components/menu/MenuLoadingItems.vue";
import MenuPanel from "@components/menu/MenuPanel.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import type { SecretChoiceData } from "@generated/types/secrets";
import { translate } from "@shared/translate";
import NewSecretFields from "../form/NewSecretFields.vue";

/**
 * The lock of a message field: the user's secrets by name, each put in the message as its token, and a new one. With a key that
 * stands in the message it opens on the new one, which takes the place of that key.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        foundKey?: string | null;
    }>(),
    {
        foundKey: null,
    },
);

const emit = defineEmits<{
    insert: [token: string];
}>();

const open = defineModel<boolean>("open", { default: false });

const LABEL = translate("secrets.frontend.menu.label");
const ICON_SIZE = 17;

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

function choose(token: string): void {
    open.value = false;
    emit("insert", token);
}
</script>

<template>
    <Popover v-model:open="open" :label="LABEL" side="above" :width="isFormShown ? 280 : undefined">
        <template #trigger="{ toggle }">
            <IconButton
                icon="lock"
                size="lg"
                :icon-size="ICON_SIZE"
                :label="LABEL"
                haspopup="dialog"
                :expanded="open"
                data-insert-secret
                @click="toggle"
            />
        </template>
        <template v-if="isFormShown">
            <NewSecretFields :found-key="foundKey" @saved="choose" @cancel="open = false" />
        </template>
        <template v-else>
            <MenuPanel :label="LABEL" data-secret-choices>
                <template v-if="choices === undefined">
                    <MenuLoadingItems :label="LABEL" />
                </template>
                <template v-else>
                    <template v-for="choice in choices" :key="choice.token">
                        <MenuItem data-secret-choice @click="choose(choice.token)">{{ choice.name }}</MenuItem>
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
