<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Field from "@components/form/Field.vue";
import type { PluginAddGitPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginAddFrame from "../../components/PluginAddFrame.vue";
import PluginSection from "../../components/PluginSection.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * Adds a plugin from one exact commit of a public Git repository.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<PluginAddGitPage>>();

// ----------[ Composables ]----------

const form = useForm({ source: "git", location: "", revision: "", commit: "" });
const refusal = usePluginRefusal();

// ----------[ Methods ]----------

function review(): void {
    form.post(props.stageHref, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <PluginAddFrame v-bind="{ title, breadcrumbs, ways, toReview, refusal }">
        <template #refused>
            <SecondaryButton size="small" :pending="form.processing" @click="review">
                {{ translate("plugins.frontend.add_git.retry") }}
            </SecondaryButton>
        </template>
        <PluginSection :title="translate('plugins.frontend.add_git.title')">
            <form class="mt-1 flex flex-col gap-3.5" @submit.prevent="review">
                <Field
                    v-model="form.location"
                    size="lg"
                    :label="translate('plugins.frontend.add_git.address')"
                    placeholder="https://"
                    :error="form.errors.location"
                />
                <div class="grid gap-3.5 @min-[560px]:grid-cols-[200px_minmax(0,1fr)]">
                    <Field
                        v-model="form.revision"
                        size="lg"
                        :label="translate('plugins.frontend.add_git.revision')"
                        :placeholder="translate('plugins.frontend.add_git.optional')"
                        :error="form.errors.revision"
                    />
                    <Field
                        v-model="form.commit"
                        size="lg"
                        :label="translate('plugins.frontend.add_git.commit')"
                        :error="form.errors.commit"
                    />
                </div>
                <PrimaryButton type="submit" class="self-start max-sm:w-full" :pending="form.processing">
                    {{ translate("plugins.frontend.add_git.review") }}
                </PrimaryButton>
            </form>
        </PluginSection>
    </PluginAddFrame>
</template>
