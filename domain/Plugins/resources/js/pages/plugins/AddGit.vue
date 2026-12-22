<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import type { PluginAddGitPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginAddFrame from "../../components/PluginAddFrame.vue";
import PluginSection from "../../components/PluginSection.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * Adds a plugin from a tag or branch of a public Git repository, or from one exact commit of it; the review shows the
 * commit that was copied.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<PluginAddGitPage>>();

const SCHEME = "https://";

// ----------[ State ]----------

const form = useForm({
    source: "git",
    location: "",
    revision: "",
    commit: "",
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
        <PluginSection :title="translate('plugins.frontend.add_git.title')">
            <form class="mt-1 flex flex-col gap-3.5" @submit.prevent="review">
                <Field
                    v-model="form.location"
                    size="lg"
                    :label="translate('plugins.frontend.add_git.address')"
                    :placeholder="SCHEME"
                    :error="form.errors.location"
                />
                <div class="grid gap-3.5 @min-[560px]:grid-cols-[200px_minmax(0,1fr)]">
                    <Field
                        v-model="form.revision"
                        size="lg"
                        :label="translate('plugins.frontend.add_git.revision')"
                        :error="form.errors.revision"
                    />
                    <Field
                        v-model="form.commit"
                        size="lg"
                        :label="translate('plugins.frontend.add_git.commit')"
                        :placeholder="translate('plugins.frontend.add_git.optional')"
                        :error="form.errors.commit"
                    />
                </div>
                <PrimaryButton type="submit" class="self-start max-sm:w-full" :pending="form.processing">
                    {{ translate(refusal ? "plugins.frontend.add_git.retry" : "plugins.frontend.add_git.review") }}
                </PrimaryButton>
            </form>
        </PluginSection>
    </PluginAddFrame>
</template>
