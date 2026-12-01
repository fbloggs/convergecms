<template>
  <DefaultField
    :field="currentField"
    :errors="errors"
    :show-help-text="showHelpText"
    :full-width-content="true"
  >
    <template #field>
      <div
        v-if="editor"
        class="tiptap-field border border-gray-300 dark:border-gray-700 rounded-lg overflow-hidden"
        :class="{ 'ring-2 ring-primary-500': focused }"
      >
        <!-- ── Toolbar ─────────────────────────────────────────────── -->
        <div class="tiptap-toolbar flex flex-wrap items-center gap-0.5 px-2 py-1.5 bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 select-none">

          <!-- Marks -->
          <TbarBtn @click="editor.chain().focus().toggleBold().run()"
            :active="editor.isActive('bold')" title="Bold (⌘B)">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 11h4.5a2.5 2.5 0 0 0 0-5H8v5zm10 4.5a4.5 4.5 0 0 1-4.5 4.5H6V4h6.5a4.5 4.5 0 0 1 3.256 7.606A4.498 4.498 0 0 1 18 15.5zM8 13v5h5.5a2.5 2.5 0 0 0 0-5H8z"/></svg>
          </TbarBtn>

          <TbarBtn @click="editor.chain().focus().toggleItalic().run()"
            :active="editor.isActive('italic')" title="Italic (⌘I)">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M15 20H7v-2h2.927l2.116-12H9V4h8v2h-2.927l-2.116 12H15v2z"/></svg>
          </TbarBtn>

          <TbarBtn @click="editor.chain().focus().toggleUnderline().run()"
            :active="editor.isActive('underline')" title="Underline (⌘U)">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 3v9a4 4 0 0 0 8 0V3h2v9a6 6 0 0 1-12 0V3h2zM4 20h16v2H4v-2z"/></svg>
          </TbarBtn>

          <TbarBtn @click="editor.chain().focus().toggleStrike().run()"
            :active="editor.isActive('strike')" title="Strikethrough">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.154 14c.23.516.346 1.09.346 1.72 0 1.342-.524 2.392-1.571 3.147C14.88 19.622 13.433 20 11.586 20c-1.64 0-3.263-.381-4.87-1.144V16.6c1.52.877 3.075 1.316 4.666 1.316 2.551 0 3.83-.732 3.839-2.197a2.21 2.21 0 0 0-.648-1.603l-.12-.116H3v-2h18v2h-3.846zm-4.078-3H7.629a4.086 4.086 0 0 1-.481-.522C6.716 9.92 6.5 9.246 6.5 8.452c0-1.236.466-2.287 1.397-3.153C8.83 4.433 10.271 4 12.222 4c1.471 0 2.879.328 4.222.984v2.152c-1.2-.687-2.515-1.03-3.946-1.03-2.48 0-3.719.782-3.719 2.346 0 .42.218.786.654 1.099.436.313.974.562 1.613.75.62.18 1.297.414 2.03.699z"/></svg>
          </TbarBtn>

          <TbarBtn @click="editor.chain().focus().toggleCode().run()"
            :active="editor.isActive('code')" title="Inline Code">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12l-5.657 5.657-1.414-1.414L21.172 12l-4.243-4.243 1.414-1.414L24 12zM2.828 12l4.243 4.243-1.414 1.414L0 12l5.657-5.657L7.07 7.757 2.828 12zm6.96 9H7.66l6.552-18h2.128L9.788 21z"/></svg>
          </TbarBtn>

          <TbarSep />

          <!-- Headings -->
          <TbarBtn @click="editor.chain().focus().toggleHeading({ level: 1 }).run()"
            :active="editor.isActive('heading', { level: 1 })" title="Heading 1">
            H<sub>1</sub>
          </TbarBtn>
          <TbarBtn @click="editor.chain().focus().toggleHeading({ level: 2 }).run()"
            :active="editor.isActive('heading', { level: 2 })" title="Heading 2">
            H<sub>2</sub>
          </TbarBtn>
          <TbarBtn @click="editor.chain().focus().toggleHeading({ level: 3 }).run()"
            :active="editor.isActive('heading', { level: 3 })" title="Heading 3">
            H<sub>3</sub>
          </TbarBtn>

          <TbarSep />

          <!-- Lists -->
          <TbarBtn @click="editor.chain().focus().toggleBulletList().run()"
            :active="editor.isActive('bulletList')" title="Bullet List">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 4h13v2H8V4zm-5-.5h3v3H3v-3zm0 7h3v3H3v-3zm0 7h3v3H3v-3zM8 11h13v2H8v-2zm0 7h13v2H8v-2z"/></svg>
          </TbarBtn>

          <TbarBtn @click="editor.chain().focus().toggleOrderedList().run()"
            :active="editor.isActive('orderedList')" title="Ordered List">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 4h13v2H8V4zM5 3v3h1v1H3V6h1V4H3V3h2zM3 14v-2.5h2V11H3v-1h3v2.5H4v.5h2v1H3zm2 5.5H3v-1h2V18H3v-1h3v4H3v-1h2v-.5zM8 11h13v2H8v-2zm0 7h13v2H8v-2z"/></svg>
          </TbarBtn>

          <TbarBtn @click="editor.chain().focus().toggleBlockquote().run()"
            :active="editor.isActive('blockquote')" title="Blockquote">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M4.583 17.321C3.553 16.227 3 15 3 13.011c0-3.5 2.457-6.637 6.03-8.188l.893 1.378c-3.335 1.804-3.987 4.145-4.247 5.621.537-.278 1.24-.375 1.929-.311 1.804.167 3.226 1.648 3.226 3.489a3.5 3.5 0 0 1-3.5 3.5c-1.073 0-2.099-.49-2.748-1.179zm10 0C13.553 16.227 13 15 13 13.011c0-3.5 2.457-6.637 6.03-8.188l.893 1.378c-3.335 1.804-3.987 4.145-4.247 5.621.537-.278 1.24-.375 1.929-.311 1.804.167 3.226 1.648 3.226 3.489a3.5 3.5 0 0 1-3.5 3.5c-1.073 0-2.099-.49-2.748-1.179z"/></svg>
          </TbarBtn>

          <TbarSep />

          <!-- Link & Image -->
          <TbarBtn @click="setLink" :active="editor.isActive('link')" title="Link">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.657 14.828l-1.414-1.414L17.657 12A4 4 0 1 0 12 6.343l-1.414 1.414-1.414-1.414 1.414-1.414a6 6 0 0 1 8.485 8.485l-1.414 1.414zm-2.829 2.829l-1.414 1.414a6 6 0 1 1-8.485-8.485l1.414-1.414 1.414 1.414L6.343 12A4 4 0 1 0 12 17.657l1.414-1.414 1.414 1.414zm-.707-10.607l1.414 1.415-7.071 7.07-1.414-1.414 7.071-7.071z"/></svg>
          </TbarBtn>

          <TbarBtn @click="insertImage" title="Insert Image">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M5 11.1l2-2 5.5 5.5 3.5-3.5 3 3V5H5v6.1zM4 3h16a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zm11.5 7a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/></svg>
          </TbarBtn>

          <TbarBtn @click="editor.chain().focus().setHorizontalRule().run()" title="Horizontal Rule">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M2 11h2v2H2v-2zm4 0h12v2H6v-2zm14 0h2v2h-2v-2z"/></svg>
          </TbarBtn>

          <TbarSep />

          <!-- Undo / Redo -->
          <TbarBtn @click="editor.chain().focus().undo().run()"
            :disabled="!editor.can().undo()" title="Undo (⌘Z)">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M5.828 7l2.536 2.536L6.95 10.95 2 6l4.95-4.95 1.414 1.414L5.828 5H13a8 8 0 1 1 0 16H4v-2h9a6 6 0 1 0 0-12H5.828z"/></svg>
          </TbarBtn>

          <TbarBtn @click="editor.chain().focus().redo().run()"
            :disabled="!editor.can().redo()" title="Redo (⌘⇧Z)">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M18.172 7H11a6 6 0 1 0 0 12h9v2h-9a8 8 0 1 1 0-16h7.172l-2.536-2.536L17.05 1.05 22 6l-4.95 4.95-1.414-1.414L18.172 7z"/></svg>
          </TbarBtn>

        </div>

        <!-- ── Editor ──────────────────────────────────────────────── -->
        <editor-content
          :editor="editor"
          class="tiptap-content"
          @focus="focused = true"
          @blur="focused = false"
        />
      </div>
    </template>
  </DefaultField>
</template>

<script>
import { Editor, EditorContent } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import Link from '@tiptap/extension-link'
import Image from '@tiptap/extension-image'
import Placeholder from '@tiptap/extension-placeholder'
import Underline from '@tiptap/extension-underline'

/* Sub-components defined inline to keep the build single-file */
const TbarBtn = {
  props: { active: Boolean, disabled: Boolean },
  template: `
    <button
      type="button"
      v-bind="$attrs"
      @click="$emit('click')"
      :disabled="disabled"
      :class="[
        'inline-flex items-center justify-center w-7 h-7 rounded text-xs font-semibold transition-colors',
        active
          ? 'bg-primary-500 text-white'
          : 'text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700',
        disabled ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer',
      ]"
    ><slot /></button>
  `,
}

const TbarSep = {
  template: `<span class="w-px h-5 bg-gray-300 dark:bg-gray-600 mx-0.5" />`,
}

export default {
  components: { EditorContent, TbarBtn, TbarSep },

  /* Use Nova's own mixins via the global LaravelNova object */
  mixins: [LaravelNova.FormField, LaravelNova.HandlesValidationErrors],

  props: ['resourceName', 'resourceId', 'field'],

  data() {
    return {
      editor: null,
      focused: false,
    }
  },

  mounted() {
    const raw = this.value
    const content = raw
      ? (typeof raw === 'string' ? JSON.parse(raw) : raw)
      : { type: 'doc', content: [] }

    this.editor = new Editor({
      extensions: [
        StarterKit,
        Underline,
        Link.configure({ openOnClick: false, HTMLAttributes: { rel: 'noopener noreferrer' } }),
        Image,
        Placeholder.configure({ placeholder: 'Write your content here…' }),
      ],
      content,
      onUpdate: ({ editor }) => {
        this.handleChange(editor.getJSON())
      },
    })
  },

  beforeUnmount() {
    this.editor?.destroy()
  },

  methods: {
    setInitialValue() {
      this.value = this.field.value ?? null
    },

    fill(formData) {
      const serialised = this.value ? JSON.stringify(this.value) : ''
      this.fillIfVisible(formData, this.fieldAttribute, serialised)
    },

    handleChange(json) {
      this.value = json
    },

    setLink() {
      const prev = this.editor.getAttributes('link').href
      const url = window.prompt('URL', prev)
      if (url === null) return
      if (url === '') {
        this.editor.chain().focus().extendMarkRange('link').unsetLink().run()
        return
      }
      this.editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run()
    },

    insertImage() {
      const url = window.prompt('Image URL')
      if (url) this.editor.chain().focus().setImage({ src: url }).run()
    },
  },
}
</script>

<style>
/* Editor typography & chrome */
.tiptap-content .ProseMirror {
  min-height: 220px;
  padding: 1rem;
  outline: none;
  line-height: 1.7;
}
.tiptap-content .ProseMirror p.is-editor-empty:first-child::before {
  content: attr(data-placeholder);
  color: #9ca3af;
  pointer-events: none;
  float: left;
  height: 0;
}
.tiptap-content .ProseMirror > * + * { margin-top: 0.75em; }
.tiptap-content .ProseMirror h1 { font-size: 1.875rem; font-weight: 700; }
.tiptap-content .ProseMirror h2 { font-size: 1.5rem;   font-weight: 700; }
.tiptap-content .ProseMirror h3 { font-size: 1.25rem;  font-weight: 600; }
.tiptap-content .ProseMirror ul  { list-style-type: disc;    padding-left: 1.5rem; }
.tiptap-content .ProseMirror ol  { list-style-type: decimal; padding-left: 1.5rem; }
.tiptap-content .ProseMirror blockquote {
  border-left: 3px solid #e5e7eb;
  padding-left: 1rem;
  color: #6b7280;
  font-style: italic;
}
.tiptap-content .ProseMirror code {
  background: #f3f4f6;
  border-radius: 0.25rem;
  padding: 0.1em 0.3em;
  font-size: 0.875em;
}
.tiptap-content .ProseMirror pre {
  background: #1e293b;
  color: #e2e8f0;
  border-radius: 0.5rem;
  padding: 1rem;
  overflow-x: auto;
}
.tiptap-content .ProseMirror pre code { background: none; padding: 0; }
.tiptap-content .ProseMirror a { color: #0284c7; text-decoration: underline; }
.tiptap-content .ProseMirror hr { border-color: #e5e7eb; margin: 1rem 0; }
.tiptap-content .ProseMirror img { max-width: 100%; border-radius: 0.25rem; }
/* Dark mode overrides */
.dark .tiptap-content .ProseMirror code    { background: #374151; }
.dark .tiptap-content .ProseMirror blockquote { border-color: #4b5563; color: #9ca3af; }
.dark .tiptap-content .ProseMirror hr      { border-color: #374151; }
</style>
