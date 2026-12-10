<script setup lang="ts">
import { Deferred, Link, router as inertia, usePoll, useProp, WhenVisible } from "@inertiajs/vue3";
import PagerLink from "../../components/PagerLink.vue";

const { visit } = inertia;
const SELECTED = ["panel.items"];
const visibleKeys = ["panel.items"];
const { value: mystery } = useProp<string>("mysteryLive");

usePoll(5000, { only: ["panel.items"] });

function refresh(): void {
    inertia.reload({ only: ["panel.items"] });
}

function leave(): void {
    visit("/call-sites", { only: SELECTED });
}

function keepRest(): void {
    inertia.reload({ except: ["panel.items"] });
}
</script>

<template>
    <Link href="/call-sites" :only="['panel.items']">Link</Link>
    <PagerLink href="/call-sites" :only="['panel.items']">Next</PagerLink>
    <WhenVisible :data="visibleKeys"><p>{{ mystery }}</p></WhenVisible>
    <Deferred :data="['panel.items']"><p>Later</p></Deferred>
    <button type="button" @click="refresh(); leave(); keepRest()">Go</button>
</template>
