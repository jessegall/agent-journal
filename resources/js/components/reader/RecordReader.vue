<script setup lang="ts">
/**
 * One record beside its list, as its page sends it: the title, a line under it, its fields, a body of text and
 * titled sections of lines.
 */
import TitledSection from "@components/display/TitledSection.vue";
import Reader from "@components/reader/Reader.vue";

type ReaderLine = { text: string; note?: string };

defineProps<{
    reader: {
        title: string;
        subtitle?: string;
        fields: { label: string; value: string }[];
        body?: string;
        sections: { title: string; lines: ReaderLine[] }[];
    };
}>();
</script>

<template>
    <div class="h-full overflow-y-auto">
        <Reader :title="reader.title" :abstract="reader.subtitle">
            <div class="space-y-5 pt-3">
                <template v-if="reader.fields.length > 0">
                    <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1.5 text-body">
                        <template v-for="field in reader.fields" :key="field.label">
                            <dt class="text-text-3">{{ field.label }}</dt>
                            <dd class="text-text">{{ field.value }}</dd>
                        </template>
                    </dl>
                </template>
                <template v-if="reader.body">
                    <p class="whitespace-pre-wrap text-body text-text">{{ reader.body }}</p>
                </template>
                <template v-for="section in reader.sections" :key="section.title">
                    <TitledSection :title="section.title" :level="3" compact>
                        <ol class="space-y-1 text-body">
                            <template v-for="(line, index) in section.lines" :key="index">
                                <li class="flex gap-3">
                                    <span class="flex-1 whitespace-pre-wrap text-text">{{ line.text }}</span>
                                    <template v-if="line.note">
                                        <span class="text-text-3">{{ line.note }}</span>
                                    </template>
                                </li>
                            </template>
                        </ol>
                    </TitledSection>
                </template>
            </div>
        </Reader>
    </div>
</template>
