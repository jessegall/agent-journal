<template>
    <header class="px-4"><slot name="header" /></header>
    <button type="button" class="px-2 py-1"><slot name="label" /></button>
    <div role="menu" class="p-1.5"><slot name="rows" /></div>
    <div class="p-0 pb-[env(safe-area-inset-bottom)]"><slot /></div>
    <p class="p-2">Text</p>
</template>
