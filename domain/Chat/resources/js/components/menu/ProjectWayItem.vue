<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import FetchedMenuItems from "@components/menu/FetchedMenuItems.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import MenuNameField from "@components/menu/MenuNameField.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import { newMethod as newChat } from "@/routes/chats";
import { translate } from "@shared/translate";
import type { ProjectChoiceData } from "@generated/types/chat";
import ProjectOptionItem from "./ProjectOptionItem.vue";

/**
 * A way to add a project, in the menu: its name in a field, a list to choose from, or a dialog. While you look for a
 * project, only the one that makes a project of the words stays.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    way: ProjectChoiceData;
    words: string;
}>();

const emit = defineEmits<{
    adding: [];
    created: [];
    open: [];
    leave: [];
}>();

// ----------[ State ]----------

const creation = useForm({
    name: "",
    next: newChat.url(),
});

// ----------[ Computed ]----------

const named = computed(() => props.words.trim());

// ----------[ Methods ]----------

function create(name: string): void {
    if (!props.way.createHref) return;

    creation.name = name.trim();
    emit("adding");

    creation.post(props.way.createHref, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            creation.reset();
            emit("created");
        },
    });
}
</script>

<template>
    <template v-if="named">
        <template v-if="way.createHref">
            <MenuItem :pending="creation.processing" @click="create(named)">
                <template #leading><MenuItemIcon icon="plus" /></template>
                {{ translate("chat.frontend.project_menu.create_named", { words: named }) }}
            </MenuItem>
            <template v-if="creation.errors.name">
                <p class="m-0 px-2 pb-1.5 text-small text-danger" role="alert">{{ creation.errors.name }}</p>
            </template>
        </template>
    </template>
    <template v-else-if="way.createHref || way.menu">
        <MenuSubmenu :label="way.option.label" :icon="way.option.icon ?? 'plus'">
            <template v-if="way.menu">
                <FetchedMenuItems
                    :mark="way.menu.mark"
                    :search-label="translate('chat.frontend.project_menu.search')"
                    @chosen="emit('leave')"
                />
            </template>
            <template v-else>
                <MenuNameField
                    v-model="creation.name"
                    :label="translate('chat.frontend.project_menu.name')"
                    :action="translate('chat.frontend.project_menu.create')"
                    :maxlength="way.nameLimit ?? undefined"
                    :refusal="creation.errors.name"
                    :pending="creation.processing"
                    @submit="create(creation.name)"
                />
            </template>
        </MenuSubmenu>
    </template>
    <template v-else>
        <ProjectOptionItem :option="way.option" fallback-icon="plus" @click="emit('open')" />
    </template>
</template>
