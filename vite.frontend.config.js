import { defineConfig } from 'vite'

// Builds the block's front-end script (`resources/js/frontend/filtered-list.js`) as one
// self-contained module with a fixed name, which each block's markup loads with
// `<script type="module">`, so a page with several blocks runs it once. `ServiceProvider` publishes
// the output directory, and `vite.config.js` builds the Control Panel assets. The output is
// committed, because a Composer install does not run npm.
export default defineConfig({
    build: {
        outDir: 'resources/dist/frontend',
        emptyOutDir: true,
        lib: {
            entry: 'resources/js/frontend/filtered-list.js',
            formats: ['es'],
            fileName: () => 'filtered-list.js',
        },
    },
})
