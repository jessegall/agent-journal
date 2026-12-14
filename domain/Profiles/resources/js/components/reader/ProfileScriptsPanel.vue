<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { ProfileScriptsPanelData } from "@generated/types/profiles";

/**
 * A profile's Scripts tab: the scripts that belong to it, each a way to its editor, and for the profile's creator the
 * form that makes one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    scripts: ProfileScriptsPanelData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({
    name: "",
    source: "",
    binding: props.scripts.binding,
});

// ----------[ Methods ]----------

function create(): void {
    form.post(props.scripts.createHref);
}
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col overflow-y-auto" data-profile-scripts>
        <header class="border-b border-line px-4 py-3">
            <h3 class="truncate text-body font-semibold">{{ scripts.title }}</h3>
        </header>
        <template v-if="scripts.scripts.length === 0">
            <p class="px-4 py-3 text-small text-text-3">{{ scripts.emptyLine }}</p>
        </template>
        <template v-for="item in scripts.scripts" :key="item.key">
            <ListPageItem :item="item" />
        </template>
        <template v-if="scripts.canCreate">
            <form
                class="flex flex-col gap-3 border-t border-line px-4 py-3"
                data-profile-script-create
                @submit.prevent="create"
            >
                <Field v-model="form.name" :label="scripts.nameLabel" :error="form.errors.name" />
                <Field
                    v-model="form.source"
                    :label="scripts.sourceLabel"
                    :error="form.errors.source"
                    multiline
                    code
                    :rows="6"
                />
                <PrimaryButton type="submit" :pending="form.processing">{{ scripts.createLabel }}</PrimaryButton>
            </form>
        </template>
    </section>
</template>
