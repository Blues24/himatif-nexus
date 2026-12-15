<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';
import { sanitizeRichText } from '@/Components/Admin/sanitizeRichText';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Mulai menulis...' },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const editor = ref(null);
const activeAlign = ref('justifyLeft');

const ALIGN_ACTIONS = [
    { command: 'justifyLeft', label: 'Rata kiri' },
    { command: 'justifyCenter', label: 'Rata tengah' },
    { command: 'justifyRight', label: 'Rata kanan' },
    { command: 'justifyFull', label: 'Rata kanan kiri (Justify)' },
];

const updateActiveAlign = () => {
    if (typeof document.queryCommandState !== 'function') {
        return;
    }

    try {
        const matched = ALIGN_ACTIONS.find((action) => document.queryCommandState(action.command));
        if (matched) {
            activeAlign.value = matched.command;
        }
    } catch {
        // Browser atau environment uji tidak mendukung queryCommandState untuk elemen ini.
    }
};

const toEditorHtml = (value) => {
    const content = String(value ?? '');
    const hasRichTextMarkup = /<\/?(?:p|div|br|strong|b|em|i|u|ul|ol|li|h2|h3|blockquote|a)(?:\s|>|\/)/i.test(content);

    if (hasRichTextMarkup) {
        return sanitizeRichText(content);
    }

    return content
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/\r?\n/g, '<br>');
};

const syncEditor = async (value) => {
    await nextTick();

    if (!editor.value) {
        return;
    }

    if (document.activeElement === editor.value) {
        return;
    }

    const html = toEditorHtml(value);
    if (editor.value.innerHTML !== html) {
        editor.value.innerHTML = html;
    }
};

watch(() => props.modelValue, syncEditor);
onMounted(() => syncEditor(props.modelValue));

const emitSanitizedContent = () => {
    emit('update:modelValue', sanitizeRichText(editor.value?.innerHTML || ''));
};

const applyCommand = (command, value = null) => {
    editor.value?.focus();
    if (typeof document.execCommand === 'function') {
        document.execCommand(command, false, value);
    }
    if (ALIGN_ACTIONS.some((action) => action.command === command)) {
        activeAlign.value = command;
    }
    updateActiveAlign();
    emitSanitizedContent();
};

const insertLink = () => {
    const url = window.prompt('Masukkan URL tautan');
    if (url) {
        applyCommand('createLink', url.trim());
    }
};

const cleanEditor = () => {
    const cleanHtml = sanitizeRichText(editor.value?.innerHTML || '');
    if (editor.value && editor.value.innerHTML !== cleanHtml) {
        editor.value.innerHTML = cleanHtml;
    }
    emit('update:modelValue', cleanHtml);
};
</script>

<template>
    <div class="rich-text-editor" :class="{ 'has-error': error }">
        <label class="rich-text-editor__label" :for="id">{{ label }}</label>

        <div class="rich-text-editor__frame">
            <div class="rich-text-editor__toolbar" role="toolbar" :aria-label="`Format ${label.toLowerCase()}`">
                <button type="button" aria-label="Tebalkan" title="Tebalkan" @mousedown.prevent="applyCommand('bold')" @keydown.enter.prevent="applyCommand('bold')" @keydown.space.prevent="applyCommand('bold')"><strong>B</strong></button>
                <button type="button" aria-label="Miringkan" title="Miringkan" @mousedown.prevent="applyCommand('italic')" @keydown.enter.prevent="applyCommand('italic')" @keydown.space.prevent="applyCommand('italic')"><em>I</em></button>
                <button type="button" aria-label="Garis bawah" title="Garis bawah" @mousedown.prevent="applyCommand('underline')" @keydown.enter.prevent="applyCommand('underline')" @keydown.space.prevent="applyCommand('underline')"><u>U</u></button>
                <span class="rich-text-editor__divider" aria-hidden="true"></span>
                <button
                    v-for="align in ALIGN_ACTIONS"
                    :key="align.command"
                    type="button"
                    :aria-label="align.label"
                    :title="align.label"
                    :aria-pressed="activeAlign === align.command ? 'true' : 'false'"
                    :class="{ 'is-active': activeAlign === align.command }"
                    @mousedown.prevent="applyCommand(align.command)"
                    @keydown.enter.prevent="applyCommand(align.command)"
                    @keydown.space.prevent="applyCommand(align.command)"
                >
                    <svg v-if="align.command === 'justifyLeft'" class="align-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                        <path d="M2 3.5h12M2 6.5h8M2 9.5h12M2 12.5h9" />
                    </svg>
                    <svg v-else-if="align.command === 'justifyCenter'" class="align-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                        <path d="M2 3.5h12M4 6.5h8M2 9.5h12M3.5 12.5h9" />
                    </svg>
                    <svg v-else-if="align.command === 'justifyRight'" class="align-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                        <path d="M2 3.5h12M6 6.5h8M2 9.5h12M5 12.5h9" />
                    </svg>
                    <svg v-else class="align-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                        <path d="M2 3.5h12M2 6.5h12M2 9.5h12M2 12.5h12" />
                    </svg>
                </button>
                <span class="rich-text-editor__divider" aria-hidden="true"></span>
                <button type="button" aria-label="Daftar berpoin" title="Daftar berpoin" @mousedown.prevent="applyCommand('insertUnorderedList')" @keydown.enter.prevent="applyCommand('insertUnorderedList')" @keydown.space.prevent="applyCommand('insertUnorderedList')">• Daftar</button>
                <button type="button" aria-label="Daftar bernomor" title="Daftar bernomor" @mousedown.prevent="applyCommand('insertOrderedList')" @keydown.enter.prevent="applyCommand('insertOrderedList')" @keydown.space.prevent="applyCommand('insertOrderedList')">1. Daftar</button>
                <button type="button" aria-label="Sisipkan tautan" title="Sisipkan tautan" @mousedown.prevent="insertLink" @keydown.enter.prevent="insertLink" @keydown.space.prevent="insertLink">Tautan</button>
            </div>

            <div
                :id="id"
                ref="editor"
                class="rich-text-editor__surface"
                contenteditable="true"
                role="textbox"
                aria-multiline="true"
                :aria-label="label"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="error ? `${id}-error` : undefined"
                :data-placeholder="placeholder"
                @input="emitSanitizedContent"
                @keyup="updateActiveAlign"
                @mouseup="updateActiveAlign"
                @focus="updateActiveAlign"
                @blur="cleanEditor"
            ></div>
        </div>

        <small v-if="error" :id="`${id}-error`" class="field-error">{{ error }}</small>
    </div>
</template>

<style scoped>
.rich-text-editor {
    display: grid;
    gap: 7px;
}

.rich-text-editor__label {
    color: #344054;
    font-size: 13px;
    font-weight: 600;
}

.rich-text-editor__frame {
    overflow: hidden;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #fff;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.rich-text-editor__frame:focus-within {
    border-color: #f97316;
    box-shadow: 0 0 0 3px rgb(249 115 22 / 18%);
}

.has-error .rich-text-editor__frame {
    border-color: #dc2626;
}

.rich-text-editor__toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    padding: 7px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
}

.rich-text-editor__toolbar button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 38px;
    min-height: 44px;
    padding: 5px 8px;
    border: 1px solid transparent;
    border-radius: 5px;
    background: transparent;
    color: #334155;
    cursor: pointer;
    font: inherit;
    font-size: 12px;
}

.align-icon {
    width: 15px;
    height: 15px;
}

.rich-text-editor__toolbar button.is-active {
    border-color: #fdba74;
    background: #fff7ed;
    color: #c2410c;
}

.rich-text-editor__toolbar button:hover,
.rich-text-editor__toolbar button:focus-visible {
    border-color: #cbd5e1;
    background: #fff;
}

.rich-text-editor__toolbar button:focus-visible {
    outline: 2px solid #c2410c;
    outline-offset: 1px;
}

.rich-text-editor__divider {
    width: 1px;
    height: 22px;
    margin: 0 3px;
    background: #cbd5e1;
}

.rich-text-editor__surface {
    min-height: 180px;
    max-height: 420px;
    overflow-y: auto;
    padding: 12px;
    color: #1f2937;
    font-size: 14px;
    line-height: 1.65;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.rich-text-editor__surface:empty::before {
    color: #64748b;
    content: attr(data-placeholder);
    pointer-events: none;
}

.rich-text-editor__surface :deep(p) {
    margin: 0 0 0.75rem;
}

.rich-text-editor__surface :deep(ul),
.rich-text-editor__surface :deep(ol) {
    margin: 0 0 0.75rem;
    padding-inline-start: 1.5rem;
}

.rich-text-editor__surface :deep(ul) {
    list-style: disc;
}

.rich-text-editor__surface :deep(ol) {
    list-style: decimal;
}

@media (max-width: 480px) {
    .rich-text-editor__toolbar {
        gap: 2px;
        padding: 5px;
    }

    .rich-text-editor__toolbar button {
        padding: 5px 6px;
    }
}
</style>
