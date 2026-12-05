import { fileURLToPath, URL } from "node:url";
import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";

export default defineConfig({
    server: {
        host: "127.0.0.1",
    },
    resolve: {
        alias: {
            "@": fileURLToPath(new URL("./resources/js", import.meta.url)),
        },
    },
    plugins: [
        !process.env.VITEST &&
            laravel({
                input: "resources/js/app.js",
                refresh: true,
            }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ].filter(Boolean),
    test: {
        environment: "happy-dom",
        include: [
            "resources/js/**/*.spec.{js,ts}",
            "tests/Frontend/**/*.spec.{js,ts}",
        ],
    },
});
