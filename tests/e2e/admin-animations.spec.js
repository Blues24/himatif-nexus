import { execSync } from "node:child_process";
import { expect, test } from "@playwright/test";

test.describe("Admin Dashboard & CRUD Drawer Animations", () => {
    test.use({ reducedMotion: "no-preference" });

    test.beforeAll(() => {
        execSync("php artisan db:seed --class=UserSeeder --no-interaction", { stdio: "ignore" });
    });

    const loginAsBphAdmin = async (page) => {
        await page.goto("/login", { waitUntil: "domcontentloaded" });
        await page.locator("#email").fill("bph@himatif.test");
        await page.locator("#password").fill("pass123");
        await Promise.all([
            page.waitForURL(/\/admin\/dashboard/),
            page.locator('button[type="submit"]').click(),
        ]);
    };

    test("dashboard stat cards and sidebar links settle visible with resolved KPI counts", async ({ page }) => {
        await loginAsBphAdmin(page);

        const sidebarLinks = page.locator("#admin-sidebar .sidebar-link");
        await expect(sidebarLinks.first()).toBeVisible();
        const linkCount = await sidebarLinks.count();
        expect(linkCount).toBeGreaterThan(2);

        const statCards = page.locator(".admin-stat-card");
        await expect(statCards).toHaveCount(4);

        // Wait for entrance fade and counter tweens (~520ms) to finish and clear inline styles
        await expect(async () => {
            for (let i = 0; i < 4; i += 1) {
                const card = statCards.nth(i);
                const opacity = await card.evaluate((el) => getComputedStyle(el).opacity);
                const valueText = (await card.locator("strong").innerText()).trim();
                expect(opacity).toBe("1");
                expect(Number.isNaN(Number(valueText))).toBe(false);
            }
            const firstLinkOpacity = await sidebarLinks.first().evaluate((el) => getComputedStyle(el).opacity);
            expect(firstLinkOpacity).toBe("1");
        }).toPass({ timeout: 2500 });
    });

    test("admin CRUD drawer animates open and preserves grid layout until leave finishes", async ({ page }) => {
        await loginAsBphAdmin(page);
        await page.goto("/admin/hak-akses", { waitUntil: "domcontentloaded" });

        const grid = page.locator(".admin-grid");
        await expect(grid).toHaveClass(/form-closed/);

        await page.getByRole("button", { name: "Tambah akun" }).click();

        const drawer = page.locator(".admin-form-panel");
        await expect(drawer).toBeVisible();
        await expect(grid).not.toHaveClass(/form-closed/);

        await expect(async () => {
            const opacity = await drawer.evaluate((el) => getComputedStyle(el).opacity);
            const transform = await drawer.evaluate((el) => el.style.transform);
            expect(opacity).toBe("1");
            expect(transform).toBe("");
        }).toPass({ timeout: 1500 });

        await page.getByRole("button", { name: "Tutup formulir akun" }).click();

        await expect(drawer).toBeHidden();
        await expect(grid).toHaveClass(/form-closed/);
    });
});

test.describe("Admin Animations - Reduced Motion", () => {
    test.use({ reducedMotion: "reduce" });

    test("renders dashboard KPIs and opens/closes drawer without animation delay", async ({ page }) => {
        await page.goto("/login", { waitUntil: "domcontentloaded" });
        await page.locator("#email").fill("bph@himatif.test");
        await page.locator("#password").fill("pass123");
        await Promise.all([
            page.waitForURL(/\/admin\/dashboard/),
            page.locator('button[type="submit"]').click(),
        ]);

        const firstCard = page.locator(".admin-stat-card").first();
        await expect(firstCard).toBeVisible();
        expect(await firstCard.evaluate((el) => getComputedStyle(el).opacity)).toBe("1");
        expect(Number.isNaN(Number((await firstCard.locator("strong").innerText()).trim()))).toBe(false);

        await page.goto("/admin/hak-akses", { waitUntil: "domcontentloaded" });
        const grid = page.locator(".admin-grid");
        await expect(grid).toHaveClass(/form-closed/);

        await page.getByRole("button", { name: "Tambah akun" }).click();
        const drawer = page.locator(".admin-form-panel");
        await expect(drawer).toBeVisible();
        await expect(grid).not.toHaveClass(/form-closed/);

        await page.getByRole("button", { name: "Tutup formulir akun" }).click();
        await expect(drawer).toBeHidden();
        await expect(grid).toHaveClass(/form-closed/);
    });
});
