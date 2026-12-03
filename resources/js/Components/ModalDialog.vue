<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { X } from '@lucide/vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        maxWidthClass?: string;
    }>(),
    {
        maxWidthClass: 'max-w-lg',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const dialogRef = ref<HTMLDialogElement | null>(null);
const titleId = `modal-title-${Math.random().toString(36).slice(2, 9)}`;

function syncDialogState(isOpen: boolean): void {
    const dialog = dialogRef.value;
    if (!dialog) {
        return;
    }

    if (isOpen && !dialog.open) {
        dialog.showModal();
    } else if (!isOpen && dialog.open) {
        dialog.close();
    }
}

function handleClose(): void {
    if (dialogRef.value) {
        dialogRef.value.returnValue = '';
    }
    emit('close');
}

function handleFallbackClick(event: MouseEvent): void {
    const dialog = dialogRef.value;
    if (!dialog || 'closedBy' in HTMLDialogElement.prototype) {
        return;
    }
    if (event.target !== dialog) {
        return;
    }
    const rect = dialog.getBoundingClientRect();
    const inside =
        rect.top <= event.clientY &&
        event.clientY <= rect.top + rect.height &&
        rect.left <= event.clientX &&
        event.clientX <= rect.left + rect.width;
    if (!inside) {
        dialog.close();
    }
}

watch(
    () => props.open,
    (val) => {
        syncDialogState(val);
    },
);

onMounted(() => {
    syncDialogState(props.open);
    dialogRef.value?.addEventListener('close', handleClose);
    dialogRef.value?.addEventListener('click', handleFallbackClick);
});

onBeforeUnmount(() => {
    dialogRef.value?.removeEventListener('close', handleClose);
    dialogRef.value?.removeEventListener('click', handleFallbackClick);
});
</script>

<template>
    <dialog
        ref="dialogRef"
        closedby="any"
        :aria-labelledby="titleId"
        :class="[
            'm-auto w-[calc(100%-2rem)] rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100',
            maxWidthClass,
        ]"
    >
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
            <h1 :id="titleId" class="text-lg font-semibold">{{ title }}</h1>
            <button
                type="button"
                class="rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                aria-label="Tutup dialog"
                @click="handleClose"
            >
                <X class="size-5" />
            </button>
        </div>
        <div class="p-6">
            <slot />
        </div>
    </dialog>
</template>
