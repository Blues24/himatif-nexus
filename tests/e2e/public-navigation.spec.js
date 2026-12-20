import { test, expect } from "@playwright/test";

/**
 * Public Navigation Tests for Guest Users
 * Tests that /beranda and /dashboard work correctly for unauthenticated users
 * Following project patterns for reduced-motion and navigation
 */

test.describe("Public Navigation - Guest Access", () => {

    test("guest sees below-the-fold sections revealed after scrolling (motion enabled)", async ({ browser }) => {
        const context = await browser.newContext({ reducedMotion: "no-preference" });
        const page = await context.newPage();
        await page.goto("/beranda", { waitUntil: "domcontentloaded" });

        // Scroll down progressively to trigger reveals
        await page.locator("#stats-banner").scrollIntoViewIfNeeded();
        await page.locator("#informasi").scrollIntoViewIfNeeded();
        await page.locator("#agenda").scrollIntoViewIfNeeded();
        await page.locator("#layanan").scrollIntoViewIfNeeded();
        await page.locator("#galeri").scrollIntoViewIfNeeded();

        await expect(page.locator("#stats-banner")).toBeVisible();
        await expect(page.locator("#informasi")).toBeVisible();
        await expect(page.locator("#agenda")).toBeVisible();
        await expect(page.locator("#layanan")).toBeVisible();
        await expect(page.locator("#galeri")).toBeVisible();

        await expect.poll(() => page.locator("#stats-banner").evaluate((el) => getComputedStyle(el).opacity)).toBe("1");
        await expect.poll(() => page.locator("#informasi").evaluate((el) => getComputedStyle(el).opacity)).toBe("1");
        await expect.poll(() => page.locator("#agenda .section-header").evaluate((el) => getComputedStyle(el).opacity)).toBe("1");
        await expect.poll(() => page.locator("#agenda .agenda-grid").evaluate((el) => getComputedStyle(el).opacity)).toBe("1");
        await expect.poll(() => page.locator("#layanan").evaluate((el) => getComputedStyle(el).opacity)).toBe("1");
        await expect.poll(() => page.locator("#galeri").evaluate((el) => getComputedStyle(el).opacity)).toBe("1");

        await context.close();
    });

    test("guest can view / and /beranda without login redirect and sees active Beranda nav", async ({ page }) => {
        // Test /beranda
        const response = await page.goto("/beranda", { waitUntil: "domcontentloaded" });

        // Should remain on /beranda (not redirect to /login)
        expect(response?.status()).toBe(200);
        await expect(page).toHaveURL(/\/beranda$/);

        // "Login Admin" link should be visible for guests
        await expect(page.getByText("Login Admin").first()).toBeVisible();

        // Hero heading should be present
        await expect(page.locator("h1")).toContainText("Himpunan Mahasiswa");

        // Guest should NOT see admin status bar
        await expect(page.getByText("Kelola Akun")).toHaveCount(0);
        await expect(page.getByText("(Sesi Admin Aktif)")).toHaveCount(0);

        // Beranda nav link has active styling (text-orange-600)
        const berandaNav = page.locator("nav a").filter({ hasText: "Beranda" }).first();
        await expect(berandaNav).toHaveClass(/text-orange-600/);

        // Test / (root redirects to beranda alt or shows same content)
        await page.goto("/", { waitUntil: "domcontentloaded" });
        await expect(page.getByText("Login Admin").first()).toBeVisible();
    });

    test("guest /dashboard request redirects to / with public Beranda content", async ({ page }) => {
        const response = await page.goto("/dashboard", { waitUntil: "domcontentloaded" });

        // Should redirect to / (beranda), not /login
        await expect(page).toHaveURL(/\/$/);
        expect(response?.status()).toBe(200);

        // Public content should be visible
        await expect(page.getByText("Login Admin").first()).toBeVisible();
        await expect(page.locator("h1")).toContainText("Himpunan Mahasiswa");
    });

    test("guest can filter #agenda activities and reset back to Semua", async ({ page }) => {
        await page.goto("/beranda", { waitUntil: "domcontentloaded" });

        // Click "Informasi" filter pill
        const informasiPill = page.locator("button").filter({ hasText: "Informasi" });
        await expect(informasiPill).toBeVisible();
        await informasiPill.click();

        // URL should stay /beranda
        await expect(page).toHaveURL(/\/beranda$/);

        // Pill should have active styling (text-white on bg-slate-900)
        const activeClass = await informasiPill.getAttribute("class");
        expect(activeClass).toContain("text-white");
        expect(activeClass).toContain("bg-slate-900");

        // Check pill text for count
        const pillText = await informasiPill.textContent();

        if (pillText.includes("(0)")) {
            // No informasi items seeded - check empty state
            await expect(page.locator("#agenda")).toContainText("Belum ada informasi yang diterbitkan");
            await expect(page.locator("#agenda").locator("button", { hasText: "Lihat Semua" })).toBeVisible();

            // Click "Lihat Semua" button
            await page.locator("#agenda").locator("button", { hasText: "Lihat Semua" }).click();

            // Check "Semua" pill becomes active
            const semuaPill = page.locator("button").filter({ hasText: "Semua" }).first();
            await expect(page.locator("#agenda")).not.toContainText("Belum ada informasi yang diterbitkan");
            const semuaClass = await semuaPill.getAttribute("class");
            expect(semuaClass).toContain("text-white");
            expect(semuaClass).toContain("bg-slate-900");
        } else {
            // Items exist - verify agenda cards show correct badges
            const agendaLinks = page.locator("#agenda a");
            const linkCount = await agendaLinks.count();

            if (linkCount > 0) {
                // Check first link has Informasi badge
                const badges = page.locator("#agenda .badge-text, #agenda span").filter({ hasText: "Informasi" });
                await expect(badges.first()).toBeVisible();

                // Check no Kegiatan badges visible
                const kegiatanBadges = page.locator("#agenda .badge-text, #agenda span").filter({ hasText: "Kegiatan" });
                await expect(kegiatanBadges).toHaveCount(0);
            }

            // Click "Semua" pill to reset
            const semuaPill = page.locator("button").filter({ hasText: "Semua" }).first();
            await semuaPill.waitFor();
            await semuaPill.click();

            // Semua pill should be active
            const semuaActiveClass = await semuaPill.getAttribute("class");
            expect(semuaActiveClass).toContain("text-white");
            expect(semuaActiveClass).toContain("bg-slate-900");
        }
    });

    test("guest can navigate gallery carousel and scroll is verified", async ({ page }) => {
        await page.goto("/beranda", { waitUntil: "domcontentloaded" });

        const docCard = page.locator("div.rounded-3xl").filter({ hasText: "DOKUMENTASI HIMPUNAN" }).first();
        await expect(docCard).toBeVisible();

        // Hover to pause auto-scroll timer
        await docCard.hover();

        // Click "Foto Selanjutnya"
        await docCard.locator("button[title=\"Foto Selanjutnya\"]").click();

        // Verify Slide 2 has /w-8/ and Slide 1 has /w-2/
        await expect(docCard.locator("button[title=\"Slide 2\"]")).toHaveClass(/w-8/);
        await expect(docCard.locator("button[title=\"Slide 1\"]")).toHaveClass(/w-2/);

        // Verify gallery container scrolled
        const galleryContainer = docCard.locator(".overflow-x-auto").first();
        await expect.poll(() => galleryContainer.evaluate((el) => el.scrollLeft)).toBeGreaterThan(0);

        // Click "Jelajahi Program"
        await page.locator("button", { hasText: "Jelajahi Program" }).click();

        // Verify #layanan is in viewport
        await expect(page.locator("#layanan")).toBeInViewport();

        // URL should stay /beranda
        await expect(page).toHaveURL(/\/beranda$/);
    });

    test("guest page navigation triggers crisp fade transition across user pages without redirect or console errors", async ({ browser }) => {
        const context = await browser.newContext({ reducedMotion: "no-preference" });
        const page = await context.newPage();
        const consoleErrors = [];
        const pageErrors = [];

        page.on("console", (msg) => {
            if (msg.type() === "error") {
                consoleErrors.push(msg.text());
            }
        });
        page.on("pageerror", (err) => {
            pageErrors.push(String(err));
        });

        await page.goto("/beranda", { waitUntil: "domcontentloaded" });
        const initialMain = page.locator('main[data-page-transition="fade"]');
        await expect(initialMain).toBeVisible();
        await expect.poll(() => initialMain.evaluate((el) => getComputedStyle(el).opacity)).toBe("1");

        // Navigate via top nav to Kegiatan
        await page.locator("nav a").filter({ hasText: "Kegiatan" }).first().click();
        await expect(page).toHaveURL(/\/kegiatan$/);
        const kegiatanMain = page.locator('main[data-page-transition="fade"]');
        await expect(kegiatanMain).toBeVisible();
        await expect.poll(() => kegiatanMain.evaluate((el) => getComputedStyle(el).opacity)).toBe("1");
        await expect.poll(() => kegiatanMain.evaluate((el) => el.style.opacity)).toBe("");

        // Navigate via top nav to Informasi
        await page.locator("nav a").filter({ hasText: "Informasi" }).first().click();
        await expect(page).toHaveURL(/\/informasi$/);
        const informasiMain = page.locator('main[data-page-transition="fade"]');
        await expect(informasiMain).toBeVisible();
        await expect.poll(() => informasiMain.evaluate((el) => getComputedStyle(el).opacity)).toBe("1");
        await expect.poll(() => informasiMain.evaluate((el) => el.style.opacity)).toBe("");

        expect(consoleErrors).toEqual([]);
        expect(pageErrors).toEqual([]);
        await context.close();
    });
});