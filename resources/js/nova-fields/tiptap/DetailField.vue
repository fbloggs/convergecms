<template>
  <div>
    <div v-if="html" class="tiptap-detail prose dark:prose-invert max-w-none" v-html="html" />
    <span v-else class="text-gray-400 dark:text-gray-600 italic text-sm">—</span>
  </div>
</template>

<script>
import { generateHTML } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import Link from '@tiptap/extension-link'
import Image from '@tiptap/extension-image'
import Underline from '@tiptap/extension-underline'

export default {
  props: ['field', 'resourceName', 'resourceId'],

  computed: {
    html() {
      const val = this.field?.value
      if (!val) return ''
      try {
        const doc = typeof val === 'string' ? JSON.parse(val) : val
        return generateHTML(doc, [StarterKit, Underline, Link, Image])
      } catch {
        return ''
      }
    },
  },
}
</script>

<style>
.tiptap-detail h1 { font-size: 1.875rem; font-weight: 700; margin-top: 1em; }
.tiptap-detail h2 { font-size: 1.5rem;   font-weight: 700; margin-top: 1em; }
.tiptap-detail h3 { font-size: 1.25rem;  font-weight: 600; margin-top: 1em; }
.tiptap-detail ul  { list-style-type: disc;    padding-left: 1.5rem; }
.tiptap-detail ol  { list-style-type: decimal; padding-left: 1.5rem; }
.tiptap-detail blockquote {
  border-left: 3px solid #e5e7eb;
  padding-left: 1rem;
  color: #6b7280;
  font-style: italic;
}
.tiptap-detail a    { color: #0284c7; text-decoration: underline; }
.tiptap-detail code { background: #f3f4f6; border-radius: .25rem; padding: .1em .3em; font-size: .875em; }
.tiptap-detail img  { max-width: 100%; border-radius: .25rem; }
</style>
