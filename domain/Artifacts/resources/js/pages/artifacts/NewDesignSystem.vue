<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, useTemplateRef, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Field from "@components/form/Field.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import Input from "@components/form/Input.vue";
import SwitchLine from "@components/form/SwitchLine.vue";
import PageBar from "@components/layout/PageBar.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import Breadcrumbs from "@components/navigation/Breadcrumbs.vue";
import { translate } from "@shared/translate";
import type { DesignSystemNewPage, ZipReportData } from "@generated/types/artifacts";
import ZipLines from "../../components/ZipLines.vue";

/**
 * The page a design system is brought in on: the zip is read first, and only one with nothing wrong is made.
 */

// ----------[ Setup ]----------

const props = defineProps<DesignSystemNewPage>();

// ----------[ State ]----------

const chooser = useTemplateRef<HTMLInputElement>("chooser");

const report = ref<ZipReportData | null>(null);

const form = useForm({
    file: null as File | null,
    title: "",
    asDefault: false,
});

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const canCreate = computed(
    () => report.value !== null && report.value.wrong.length === 0 && form.title.trim() !== "" && !form.processing,
);

// ----------[ Watchers ]----------

watch(
    () => page.flash.zipReport as ZipReportData | undefined,
    (found) => {
        if (found === undefined) return;

        report.value = found;

        if (form.title === "") form.title = found.title;
    },
    { immediate: true },
);

// ----------[ Methods ]----------

function take(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    input.value = "";

    if (file === undefined) return;

    form.file = file;
    form.title = "";
    report.value = null;

    form.post(props.checkHref, { preserveState: true, preserveScroll: true });
}

function create(): void {
    if (!canCreate.value) return;

    form.post(props.createHref, { preserveState: true });
}
</script>

<template>
    <form class="flex h-full min-h-0 flex-1 flex-col" data-new-design-system @submit.prevent="create">
        <PageBar class="gap-1 pr-3 pl-4 text-body">
            <PagesButton />
            <Breadcrumbs :steps="breadcrumbs" :title="translate('artifacts.frontend.system.new')">
                <span class="block truncate font-medium">{{ translate("artifacts.frontend.system.new") }}</span>
            </Breadcrumbs>
            <span class="flex-1" />
            <PrimaryButton type="submit" :disabled="!canCreate" :pending="form.processing" data-create-system>
                {{ translate("artifacts.frontend.system.create") }}
            </PrimaryButton>
        </PageBar>
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <div class="mx-auto flex w-full max-w-170 flex-col gap-6 px-4 pt-6 pb-12">
                <div class="flex flex-col">
                    <FieldLabel>{{ translate("artifacts.frontend.system.file") }}</FieldLabel>
                    <input
                        ref="chooser"
                        type="file"
                        accept=".zip,application/zip"
                        hidden
                        data-zip-file
                        @change="take"
                    />
                    <div class="flex items-center gap-3 rounded-card border border-border-1 px-3.5 py-3">
                        <span class="min-w-0 flex-1">
                            <template v-if="form.file !== null">
                                <span class="block truncate">{{ form.file.name }}</span>
                                <span class="block text-small text-text-3">
                                    {{
                                        report === null
                                            ? translate("artifacts.frontend.system.reading")
                                            : translate("artifacts.frontend.system.files", {
                                                  count: String(report.files),
                                                  size: report.size,
                                              })
                                    }}
                                </span>
                            </template>
                        </span>
                        <SecondaryButton type="button" :disabled="form.processing" @click="chooser?.click()">
                            {{
                                translate(
                                    form.file === null
                                        ? "artifacts.frontend.system.choose"
                                        : "artifacts.frontend.system.choose_another",
                                )
                            }}
                        </SecondaryButton>
                    </div>
                    <template v-if="form.errors.file">
                        <p class="pt-1 text-small text-danger" role="alert">{{ form.errors.file }}</p>
                    </template>
                </div>
                <template v-if="report !== null">
                    <template v-if="report.wrong.length === 0">
                        <Field
                            v-slot="{ id, invalid }"
                            :label="translate('artifacts.frontend.system.title')"
                            :error="form.errors.title"
                        >
                            <Input :id="id" v-model="form.title" :invalid="invalid" maxlength="200" />
                        </Field>
                    </template>
                    <template v-if="canSetDefault && report.wrong.length === 0">
                        <SwitchLine
                            v-model="form.asDefault"
                            :label="translate('artifacts.frontend.choice.of_journal')"
                        />
                    </template>
                    <ZipLines
                        :title="translate('artifacts.frontend.system.wrong')"
                        tone="wrong"
                        :lines="report.wrong"
                    />
                    <ZipLines
                        :title="translate('artifacts.frontend.system.left_out')"
                        tone="left"
                        :lines="report.leftOut"
                    />
                    <ZipLines
                        :title="
                            translate(
                                report.wrong.length === 0
                                    ? 'artifacts.frontend.system.what'
                                    : 'artifacts.frontend.system.good',
                            )
                        "
                        tone="good"
                        :lines="report.good"
                    />
                </template>
            </div>
        </div>
    </form>
</template>
