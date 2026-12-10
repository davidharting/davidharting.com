#!/usr/bin/env node
// Screenshot a page of the running app the way Katie and David see it: a phone.
//
// Usage: node .claude/skills/verify/scripts/screenshot.cjs <path or url> <out.png> [options]
//   --base <url>   app URL for a bare path (default http://localhost:8000)
//   --login        log in first as the seeded admin, admin@example.com / password
//   --dark         dark color scheme (default light)
//   --desktop      1280x800 instead of a 390x844 phone
//   --full         capture the full page, not just the first screen
//
// Prints the final URL, the HTTP status, and any console errors, which are
// part of the evidence: a screenshot of an error page is not a proof.
//
// Needs Playwright on Node's path. Cloud sandboxes have it preinstalled; it is
// not a project dependency.
const { chromium } = require("playwright");

const args = process.argv.slice(2);
const flag = (name) => args.includes(`--${name}`);
const option = (name, fallback) => {
    const index = args.indexOf(`--${name}`);
    return index === -1 ? fallback : args[index + 1];
};
const positional = args.filter(
    (arg, i) => !arg.startsWith("--") && args[i - 1] !== "--base",
);
const [target, out] = positional;

if (!target || !out) {
    console.error(
        "Usage: node .claude/skills/verify/scripts/screenshot.cjs <path or url> <out.png> [--base url] [--login] [--dark] [--desktop] [--full]",
    );
    process.exit(2);
}

const base = option("base", "http://localhost:8000").replace(/\/$/, "");
const url = target.startsWith("http") ? target : `${base}${target}`;

(async () => {
    const browser = await chromium.launch();
    const isDesktop = flag("desktop");
    const context = await browser.newContext({
        viewport: isDesktop
            ? { width: 1280, height: 800 }
            : { width: 390, height: 844 },
        deviceScaleFactor: 2,
        isMobile: !isDesktop,
        hasTouch: !isDesktop,
        colorScheme: flag("dark") ? "dark" : "light",
    });
    const page = await context.newPage();
    const consoleErrors = [];
    page.on(
        "console",
        (message) =>
            message.type() === "error" && consoleErrors.push(message.text()),
    );
    page.on("pageerror", (error) => consoleErrors.push(error.message));

    if (flag("login")) {
        await page.goto(`${new URL(url).origin}/login`);
        await page.fill('input[name="email"]', "admin@example.com");
        await page.fill('input[name="password"]', "password");
        await page.click('input[type="submit"]');
        await page
            .waitForURL((current) => current.pathname !== "/login")
            .catch(() => {
                console.error(
                    "Login failed: still on /login. Is the dev database seeded (php artisan migrate:fresh --seed)?",
                );
                process.exit(1);
            });
    }

    const response = await page.goto(url, { waitUntil: "networkidle" });
    await page.screenshot({ path: out, fullPage: flag("full") });

    console.log(`url:    ${page.url()}`);
    if (new URL(page.url()).pathname !== new URL(url).pathname) {
        console.log(
            `note:   redirected from ${url}; status is the final page's`,
        );
    }
    console.log(`status: ${response ? response.status() : "none"}`);
    console.log(`saved:  ${out}`);
    console.log(
        consoleErrors.length
            ? `console errors:\n  ${consoleErrors.join("\n  ")}`
            : "console errors: none",
    );

    await browser.close();
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
