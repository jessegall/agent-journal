<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import type { PluginAddFolderPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginAddFrame from "../../components/PluginAddFrame.vue";
import PluginSection from "../../components/PluginSection.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * Adds a plugin from a folder in the imports folder of the server.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<PluginAddFolderPage>>();

// ----------[ State ]----------

const form = useForm({
    source: "folder",
    location: "",
});

// ----------[ Composables ]----------

const refusal = usePluginRefusal();

// ----------[ Methods ]----------

function review(): void {
    form.post(props.stageHref, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <PluginAddFrame v-bind="{ title, breadcrumbs, ways, toReview, refusal }">
        <PluginSection :title="translate('plugins.frontend.add_folder.title')">
            <form class="mt-1 flex flex-col gap-3.5" @submit.prevent="review">
                <Field
                    v-model="form.location"
                    size="lg"
                    :label="translate('plugins.frontend.add_folder.folder')"
                    :hint="translate('plugins.frontend.add_folder.where')"
                    :error="form.errors.location"
                />
                <PrimaryButton type="submit" class="self-start max-sm:w-full" :pending="form.processing">
                    {{ translate("plugins.frontend.add_folder.review") }}
                </PrimaryButton>
            </form>
        </PluginSection>
    </PluginAddFrame>
</template>
