import { defineConfig, devices } from "@playwright/test";
import fs from "node:fs";

/**
 * Playwright test configuration for e2e tests
 * Uses /usr/bin/chromium if available, otherwise playwright's bundled browser
 */
export default defineConfig({
    testDir: "./tests/e2e",
    // Only run these tests with npx playwright test
    testMatch: "**/*.spec.js",

    /* Run tests in parallel */
    fullyParallel: false,
    workers: 1,

    /* Fail the build on CI if test failures or skipped tests */
    reporter: "list",

    /* Shared settings for all the projects */
    use: {
        baseURL: "http://127.0.0.1:8010",
        reducedMotion: "reduce",
        bypassCSP: true,
    },

    /* Configure projects for different browsers */
    projects: [
        {
            name: "chromium",
            use: {
                ...devices["Desktop Chrome"],
                headless: true,
                ...(fs.existsSync("/usr/bin/chromium")
                    ? { launchOptions: { executablePath: "/usr/bin/chromium" } }
                    : {}),
            },
        },
    ],

    /* Run your server by starting a fixture */
    webServer: {
        command: "PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=127.0.0.1 --port=8010",
        url: "http://127.0.0.1:8010",
        reuseExistingServer: !process.env.CI,
        timeout: 120000,
        env: {
            APP_URL: "http://127.0.0.1:8010",
        },
    },
});