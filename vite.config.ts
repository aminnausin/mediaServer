import { defineConfig, loadEnv } from 'vite';
import { viteStaticCopy } from 'vite-plugin-static-copy';
import { fileURLToPath } from 'node:url';
import { visualizer } from 'rollup-plugin-visualizer';

import viteCompression from 'vite-plugin-compression';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import Icons from 'unplugin-icons/vite';
import vue from '@vitejs/plugin-vue';

const env = loadEnv('.env', process.cwd());

export default defineConfig({
    mode: env.VITE_APP_ENV === 'local' ? 'development' : 'production',
    plugins: [
        env.VITE_APP_ENV === 'local'
            ? visualizer({
                  gzipSize: true,
                  brotliSize: true,
              })
            : undefined,
        tailwindcss(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
                compilerOptions: {
                    isCustomElement: (tag) => tag === 'am-lyrics',
                },
            },
        }),
        viteStaticCopy({
            targets: [
                { src: 'node_modules/@jellyfin/libass-wasm/dist/js/subtitles-octopus.js', dest: 'lib/subtitles-octopus', rename: { stripBase: true } },
                { src: 'node_modules/@jellyfin/libass-wasm/dist/js/subtitles-octopus-worker.js', dest: 'lib/subtitles-octopus', rename: { stripBase: true } },
                { src: 'node_modules/@jellyfin/libass-wasm/dist/js/subtitles-octopus-worker.wasm', dest: 'lib/subtitles-octopus', rename: { stripBase: true } },
            ],
        }),
        Icons({
            compiler: 'vue3',
            autoInstall: true,
        }),
        viteCompression(),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            '@css': fileURLToPath(new URL('./resources/css', import.meta.url)),
            vue: 'vue/dist/vue.runtime.esm-bundler.js',
        },
    },
    server: {
        host: true,
        cors: {
            origin: '*',
        },
        hmr: {
            host: env.VITE_APP_HOST,
        },
        watch: {
            ignored: ['**/.git/**', '**/storage/**', '**/bootstrap/cache/**', '**/vendor/**', '**/coverage/**', '.phpunit.result.cache', '**/tests/**', '**/app/**'],
        },
    },
    build: {
        reportCompressedSize: true, // Shows gzip sizes
        rollupOptions: {
            output: {
                manualChunks(id) {
                    console.log('Building:', id); // Logs every local file
                    if (id.includes('unplugin-icons') || id.includes('~icons') || id.includes('/icons/')) {
                        // icons-bundle
                    }

                    if (!id.includes('node_modules')) return;

                    if (id.includes('lodash') || id.includes('lodash-es')) {
                        return 'vendor-utils';
                    }

                    if (id.includes('axios') || id.includes('@tanstack') || id.includes('pusher') || id.includes('laravel-echo') || id.includes('nprogress')) {
                        // vendor-bootstrap
                    }

                    if (id.includes('chart')) {
                        return 'vendor-charts';
                    }

                    if (id.includes('/node_modules/vue/') || id.includes('/node_modules/@vue/') || id.includes('/node_modules/vue-router/')) {
                        return 'vendor-core';
                    }
                },
            },
        },
    },
});
