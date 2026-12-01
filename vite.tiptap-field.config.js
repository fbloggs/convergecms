import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [vue()],
  publicDir: false,
  build: {
    lib: {
      entry: 'resources/js/nova-fields/tiptap/field.js',
      name: 'TiptapField',
      formats: ['iife'],
      fileName: () => 'field.js',
      cssFileName: 'field',
    },
    rollupOptions: {
      external: ['vue'],
      output: {
        globals: { vue: 'Vue' },
        assetFileNames: '[name][extname]',
      },
    },
    outDir: 'public/vendor/tiptap-field',
    emptyOutDir: true,
    minify: true,
  },
})
