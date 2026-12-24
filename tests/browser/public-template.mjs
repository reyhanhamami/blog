// Template Manager QA. Uses an installed playwright-core and Chromium; no application dependency.
// Usage: node tests/browser/public-template.mjs [flow|settings|brand|matrix:classic|matrix:corporate-modern]
import assert from 'node:assert/strict';
import { mkdir } from 'node:fs/promises';
import { pathToFileURL } from 'node:url';

const { chromium } = await import(pathToFileURL(process.env.PLAYWRIGHT_MODULE).href);
const bases = (process.env.TEMPLATE_QA_URLS || 'http://127.0.0.1:8767').split(',');
for (const base of bases) if (!['localhost', '127.0.0.1'].includes(new URL(base).hostname)) throw new Error('Local isolated QA server only.');
const out = process.env.TEMPLATE_QA_OUT || 'storage/app/public-template-qa';
await mkdir(out, { recursive: true });
const browser = await chromium.launch({ headless: true, executablePath: process.env.THEME_QA_CHROMIUM });
const userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36';
const pixel = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jGZkAAAAASUVORK5CYII=', 'base64');
const errors = [];

async function context(baseURL, width = 1440) {
    const created = await browser.newContext({ baseURL, userAgent, viewport: { width, height: 900 } });
    await created.route('https://i.ytimg.com/**', route => route.fulfill({ contentType: 'image/png', body: pixel }));
    created.setDefaultTimeout(12000);
    created.on('page', page => {
        page.on('pageerror', error => errors.push(`${page.url()}: ${error.message}`));
        page.on('console', message => { if (message.type() === 'error' && !message.location().url?.endsWith('/tidak-ada-halaman')) errors.push(`${page.url()}: ${message.text()}`); });
    });
    return created;
}
const cssVar = (page, name) => page.locator('body').evaluate((node, key) => getComputedStyle(node).getPropertyValue(key).trim(), name);

async function flow() {
    const admin = await context(bases[0]);
    const visitor = await context(bases[0]);
    const page = await admin.newPage();
    const visit = await visitor.newPage();
    const template = async () => { await visit.goto('/'); return (await visit.locator('body').getAttribute('class')).includes('template-corporate-modern') ? 'corporate-modern' : 'classic'; };
    await page.goto('/admin/login');
    await page.locator('#email').fill('theme-qa@example.test');
    await page.locator('#password').fill('Theme-QA-local-only');
    await Promise.all([page.waitForURL('**/admin'), page.getByRole('button', { name: 'Masuk', exact: true }).click()]);
    await page.goto('/admin/settings');
    assert.equal(await page.locator('[data-template-card]').count(), 2);
    await page.locator('#public-template').scrollIntoViewIfNeeded();
    await page.waitForFunction(() => [...document.querySelectorAll('[data-template-card] img')].every(image => image.complete && image.naturalWidth > 0));
    await page.locator('#public-template').screenshot({ path: `${out}/admin-selector.png` });

    const corporate = page.locator('[data-template-card="corporate-modern"]');
    await corporate.getByRole('button', { name: 'Pilih Template' }).click();
    await page.getByText('Dipilih, belum aktif').waitFor();
    await page.waitForFunction(() => document.querySelector('#theme-primary')?.value === '#00795b');
    assert.equal(await template(), 'classic', 'selecting does not change the site');

    // Preview unsaved colors in a new tab.
    await page.locator('#theme-primary').fill('#0055aa');
    const [preview] = await Promise.all([admin.waitForEvent('page'), corporate.getByRole('button', { name: 'Preview', exact: true }).click()]);
    await preview.waitForURL('**/settings/templates/preview');
    const frame = preview.frameLocator('iframe[name="template-preview"]');
    await frame.locator('body.template-corporate-modern [data-template-preview-banner]').waitFor();
    assert.equal(await frame.locator('body').evaluate(node => getComputedStyle(node).getPropertyValue('--public-primary').trim()), '#0055aa');
    assert.equal(await frame.locator('[data-visit-receipt]').count(), 0, 'preview is not counted');
    assert.equal(await frame.locator('meta[name="robots"]').getAttribute('content'), 'noindex,nofollow');
    await frame.locator('.cm-nav').waitFor({ state: 'visible' }); // Desktop layout despite the narrower CMS column.
    await preview.screenshot({ path: `${out}/preview-desktop.png` });
    await preview.getByRole('button', { name: 'Mobile' }).click();
    await preview.waitForFunction(() => Math.round(document.querySelector('iframe').getBoundingClientRect().width) === 390);
    await frame.locator('.public-menu-toggle').waitFor({ state: 'visible' });
    await preview.screenshot({ path: `${out}/preview-mobile.png` });
    await preview.getByRole('link', { name: 'Kelas', exact: true }).last().click();
    await frame.locator('h1', { hasText: 'Kelas' }).waitFor();
    assert.equal(await template(), 'classic', 'preview does not change the site');
    await preview.getByRole('button', { name: 'Akhiri preview' }).first().click();
    await preview.waitForURL('**/admin/settings**');
    await preview.goto('/');
    assert.equal(await preview.locator('[data-template-preview-banner]').count(), 0);
    await preview.close();

    // Contact settings reach the public footer.
    await page.locator('#contact').scrollIntoViewIfNeeded();
    await page.locator('#contact').screenshot({ path: `${out}/contact-settings.png` });
    await visit.goto('/');
    assert.equal(await visit.locator('footer a[href^="https://wa.me/62"]').count(), 1);
    assert.equal(await visit.locator('footer a[href^="tel:"]').count(), 1);

    // Activate, then restore the previous template.
    await page.getByRole('button', { name: 'Simpan dan Aktifkan Template' }).click();
    await page.getByRole('button', { name: 'Simpan dan aktifkan', exact: true }).click();
    await page.getByText('Corporate Modern sekarang aktif.').waitFor();
    assert.equal(await template(), 'corporate-modern');
    assert.equal(await cssVar(visit, '--public-primary'), '#0055aa');
    assert.equal(await visit.locator('[data-visit-receipt]').count(), 1, 'exactly one visit receipt');
    await page.getByRole('button', { name: 'Kembali ke Besofton Classic' }).click();
    await page.getByRole('button', { name: 'Kembalikan template' }).click();
    await page.getByText('Besofton Classic sekarang aktif.').waitFor();
    assert.equal(await template(), 'classic');
    assert.equal(await cssVar(visit, '--public-primary'), '#e8af4b', 'Classic colors preserved');

    // Corporate Modern still has its own saved color; reset to its default and activate.
    await corporate.getByRole('button', { name: 'Pilih Template' }).click();
    await page.waitForFunction(() => document.querySelector('#theme-primary')?.value === '#0055aa');
    await page.getByRole('button', { name: 'Default template', exact: true }).click();
    await page.waitForFunction(() => document.querySelector('#theme-primary')?.value === '#00795b' && document.querySelector('[data-theme-form]')?.dataset.dirty === '1');
    await page.getByRole('button', { name: 'Simpan dan Aktifkan Template' }).click();
    await page.getByRole('button', { name: 'Simpan dan aktifkan', exact: true }).click();
    await page.getByText('Corporate Modern sekarang aktif.').waitFor();
    assert.equal(await template(), 'corporate-modern');

    // Section settings, including the shared image picker.
    await page.goto('/admin/settings/templates/corporate-modern/sections');
    await page.locator('#order-events').fill('5');
    await page.locator('[data-home-image-choose]').click();
    await page.locator('[data-home-picker-url]').waitFor({ state: 'visible' });
    await page.locator('[data-home-picker-cancel]').click();
    await page.screenshot({ path: `${out}/admin-sections.png`, fullPage: true });
    await page.getByRole('button', { name: 'Simpan section' }).click();
    await page.getByText('Section homepage Corporate Modern disimpan.').waitFor();
    await visit.goto('/');
    assert.equal(await visit.locator('.cm-section').first().getAttribute('aria-labelledby'), 'cm-events-title', 'section order applies');
    await page.locator('#order-events').fill('60');
    await page.getByRole('button', { name: 'Simpan section' }).click();
    await page.getByText('Section homepage Corporate Modern disimpan.').waitFor();
    for (const width of [1440, 768, 390]) {
        await page.setViewportSize({ width, height: 900 });
        for (const url of ['/admin/settings', '/admin/settings/templates/corporate-modern/sections']) {
            await page.goto(url);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, `${url} overflow ${width}`);
        }
    }
    console.log('Flow passed.');
}

/** Social media, header buttons, footer and hero mode, saved through the CMS forms and checked on both templates. */
async function settings() {
    const admin = await context(bases[0]);
    const page = await admin.newPage();
    await page.goto('/admin/login');
    await page.locator('#email').fill('theme-qa@example.test');
    await page.locator('#password').fill('Theme-QA-local-only');
    await Promise.all([page.waitForURL('**/admin'), page.getByRole('button', { name: 'Masuk', exact: true }).click()]);
    await page.goto('/admin/settings');
    for (const template of ['classic', 'corporate-modern']) {
        const box = page.locator(`[data-header-cta="${template}"]`);
        if (!await box.evaluate(node => node.open)) await box.locator('summary').click();
        for (const [button, label, url, icon, style] of [['primary', 'Daftar Keanggotaan', '/kelas', 'users', 'solid'], ['secondary', 'Pelajari Lebih Lanjut', '/topik', '', 'outline']]) {
            await box.locator(`[type=checkbox][name="header_cta[${template}][${button}][visible]"]`).check();
            await box.locator(`#cta-${template}-${button}-label`).fill(label);
            await box.locator(`#cta-${template}-${button}-url`).fill(url);
            await box.locator(`#cta-${template}-${button}-icon`).selectOption(icon);
            await box.locator(`#cta-${template}-${button}-style`).selectOption(style);
        }
    }
    const social = { facebook: 'https://facebook.com/example', youtube: 'https://youtube.com/@example', tiktok: 'https://tiktok.com/@example', x: 'https://x.com/example', whatsapp: 'https://wa.me/620000000000', telegram: 'https://t.me/example' };
    for (const [platform, url] of Object.entries(social)) await page.locator(`#social-${platform}`).fill(url);
    await page.locator('#social-telegram-order').fill('1');
    await page.getByLabel('Tampilkan LinkedIn').uncheck();
    await page.locator('#footer_description').fill('Deskripsi footer dari CMS untuk pemeriksaan QA.');
    await page.locator('#footer_copyright').fill('© {tahun} Contoh Organisasi QA. Teks dari CMS.');
    for (const id of ['header-cta', 'social-media', 'footer']) await page.locator(`#${id}`).screenshot({ path: `${out}/cms-${id}.png` });
    await page.getByRole('button', { name: 'Simpan pengaturan' }).click();
    await page.getByText('Pengaturan homepage berhasil diperbarui.').waitFor();
    assert.equal(await page.locator('#social-telegram').inputValue(), social.telegram);
    for (const width of [1440, 768, 390]) {
        await page.setViewportSize({ width, height: 900 });
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, `settings overflow ${width}`);
    }
    await page.setViewportSize({ width: 1440, height: 900 });

    const inspect = async template => Promise.all([1440, 1290, 1024, 768, 390].map(async (width, index) => {
        const visitor = await context(bases[index % bases.length], width);
        const tab = await visitor.newPage();
        for (const url of ['/', '/theme-qa-article', '/kelas']) {
            await tab.goto(url);
            const problems = await tab.evaluate(() => {
                const shown = node => node.getClientRects().length > 0;
                const found = document.documentElement.scrollWidth > innerWidth ? ['overflow'] : [];
                for (const selector of ['.public-site-header > div', '.public-header-actions', '.public-footer-social', '.cm-social', '.public-footer-inner', '.cm-footer-inner']) for (const row of document.querySelectorAll(selector)) {
                    const boxes = [...row.children].filter(shown).map(node => node.getBoundingClientRect());
                    if (boxes.some((a, i) => boxes.slice(i + 1).some(b => Math.min(a.right, b.right) - Math.max(a.left, b.left) > 1 && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 1))) found.push(`overlap ${selector}`);
                }
                for (const image of document.images) if (image.complete && image.currentSrc && !image.naturalWidth) found.push(`broken ${image.currentSrc}`);
                return found;
            });
            assert.deepEqual(problems, [], `${template} ${width} ${url}`);
            const links = await tab.locator('footer :is(.public-footer-social, .cm-social) a').evaluateAll(nodes => nodes.map(node => [node.href, node.rel, node.querySelectorAll('svg').length]));
            assert.equal(links[0][0], 'https://t.me/example');
            assert.ok(links.every(([href, rel, icons]) => rel === 'noopener noreferrer' && icons === 1 && !href.includes('linkedin')));
            assert.equal(links.length, 7);
            assert.ok((await tab.locator('footer').innerText()).includes(`© ${new Date().getFullYear()} Contoh Organisasi QA. Teks dari CMS.`));
        }
        await tab.goto('/');
        if ([1440, 390].includes(width)) await tab.screenshot({ path: `${out}/settings-${template}-${width}.png`, fullPage: true });
        else await tab.screenshot({ path: `${out}/settings-${template}-${width}.png` });
        // The button works from the header or, when there is no room, from the menu. Login stays available.
        const toggle = tab.locator('.public-menu-toggle');
        if (await toggle.isVisible()) {
            await toggle.click();
            await tab.locator('#public-mobile-menu a[href$="/login"]').waitFor({ state: 'visible' });
            await tab.locator('#public-mobile-menu a', { hasText: 'Pelajari Lebih Lanjut' }).click();
            await tab.waitForURL('**/topik');
        } else {
            assert.ok(await tab.locator('.public-login-link').isVisible());
            await tab.locator('.public-header-actions a', { hasText: 'Daftar Keanggotaan' }).click();
            await tab.waitForURL('**/kelas');
        }
        await visitor.close();
    }));
    await inspect('classic');
    await page.locator('[data-template-card="corporate-modern"]').getByRole('button', { name: 'Pilih Template' }).click();
    await page.getByRole('button', { name: 'Simpan dan Aktifkan Template' }).click();
    await page.getByRole('button', { name: 'Simpan dan aktifkan', exact: true }).click();
    await page.getByText('Corporate Modern sekarang aktif.').waitFor();
    await inspect('corporate-modern');

    // Contain shows the whole photo at its own ratio.
    await page.goto('/admin/settings/templates/corporate-modern/sections');
    await page.locator('#content-hero-image_fit').selectOption('contain');
    await page.getByRole('button', { name: 'Simpan section' }).click();
    await page.getByText('Section homepage Corporate Modern disimpan.').waitFor();
    for (const width of [1440, 768, 390]) {
        const visitor = await context(bases[0], width);
        const tab = await visitor.newPage();
        await tab.goto('/');
        const image = tab.locator('.is-contain .cm-hero-frame img');
        const { box, frame, natural } = await image.evaluate(node => ({ box: node.getBoundingClientRect().toJSON(), frame: node.parentElement.getBoundingClientRect().toJSON(), natural: node.naturalWidth / node.naturalHeight }));
        assert.ok(Math.abs(box.width / box.height - natural) < 0.02, `ratio ${width}`);
        assert.ok(box.left >= frame.left && box.right <= frame.right + 1 && box.top >= frame.top && box.bottom <= frame.bottom + 1, `inside ${width}`);
        assert.equal(await tab.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        await tab.screenshot({ path: `${out}/hero-contain-${width}.png` });
        await visitor.close();
    }
    await page.goto('/admin/settings');
    await page.getByRole('button', { name: 'Kembali ke Besofton Classic' }).click();
    await page.getByRole('button', { name: 'Kembalikan template' }).click();
    await page.getByText('Besofton Classic sekarang aktif.').waitFor();
    console.log('Settings passed.');
}

/** Rebrands the site through the CMS and checks that no visitor-facing text or artwork keeps the old brand. */
async function brand() {
    const admin = await context(bases[0]);
    const page = await admin.newPage();
    await page.goto('/admin/login');
    await page.locator('#email').fill('theme-qa@example.test');
    await page.locator('#password').fill('Theme-QA-local-only');
    await Promise.all([page.waitForURL('**/admin'), page.getByRole('button', { name: 'Masuk', exact: true }).click()]);
    await page.goto('/admin/settings');
    await page.locator('#site_name').fill('KGN Institute');
    await page.locator('#newsletter_heading').fill('Kabar KGN Institute');
    await page.locator('#newsletter_button').fill('Berlangganan');
    await page.locator('#footer_credit').fill('Website oleh Tim QA');
    // Two image fields share one picker; choosing one must not change the other.
    const hero = await page.locator('#homepage [data-home-image-value]').inputValue();
    await page.locator('#seo [data-home-image-choose]').click();
    await page.locator('[data-home-picker-tab="url"]').click();
    await page.locator('[data-home-picker-url]').fill(`${bases[0]}/images/grid-image/image-02.png`);
    await page.locator('[data-home-picker-apply]').click();
    assert.match(await page.locator('#seo [data-home-image-value]').inputValue(), /image-02/);
    assert.equal(await page.locator('#homepage [data-home-image-value]').inputValue(), hero);
    for (const id of ['branding', 'seo', 'newsletter']) await page.locator(`#${id}`).screenshot({ path: `${out}/brand-cms-${id}.png` });
    await page.getByRole('button', { name: 'Simpan pengaturan' }).click();
    await page.getByText('Pengaturan homepage berhasil diperbarui.').waitFor();

    const urls = ['/', '/template-qa-0', '/kategori', '/cari', '/login', '/register', '/tidak-ada-halaman'];
    const inspect = async template => Promise.all([1440, 390].map(async (width, index) => {
        const visitor = await context(bases[index % bases.length], width);
        const tab = await visitor.newPage();
        for (const url of urls) {
            await tab.goto(url);
            const where = `${template} ${width} ${url}`;
            const found = await tab.evaluate(() => ({
                text: document.title + document.body.innerText + [...document.querySelectorAll('[aria-label], [alt], [placeholder]')].map(node => [node.ariaLabel, node.alt, node.placeholder].join(' ')).join(' ') + [...document.querySelectorAll('meta[content]')].map(node => node.content).join(' '),
                images: [...document.images].map(image => image.currentSrc || image.src),
                broken: [...document.images].filter(image => image.complete && image.currentSrc && !image.naturalWidth).length,
                initials: document.querySelectorAll('.public-brand-initial').length,
                overflow: document.documentElement.scrollWidth > innerWidth,
            }));
            assert.equal(/besofton/i.test(found.text.replaceAll('besofton_visitor', '')), false, `${where}: ${found.text.match(/.{0,60}besofton.{0,40}/i)?.[0]}`);
            assert.ok(found.text.includes('KGN Institute'), where);
            assert.equal(found.images.some(src => src.includes('besofton-mark')), false, where);
            assert.deepEqual([found.broken, found.initials, found.overflow], [0, 2, false], where);
        }
        await tab.goto('/');
        await tab.screenshot({ path: `${out}/brand-${template}-${width}.png`, fullPage: true });
        await visitor.close();
    }));
    await inspect('classic');
    await page.locator('[data-template-card="corporate-modern"]').getByRole('button', { name: 'Pilih Template' }).click();
    await page.getByRole('button', { name: 'Simpan dan Aktifkan Template' }).click();
    await page.getByRole('button', { name: 'Simpan dan aktifkan', exact: true }).click();
    await page.getByText('Corporate Modern sekarang aktif.').waitFor();
    await inspect('corporate-modern');
    await page.getByRole('button', { name: 'Kembali ke Besofton Classic' }).click();
    await page.getByRole('button', { name: 'Kembalikan template' }).click();
    await page.getByText('Besofton Classic sekarang aktif.').waitFor();
    // The article analyzer previews the configured title.
    await page.goto('/admin/posts');
    await page.locator('a[href*="/posts/"][href$="/edit"]').first().click();
    await page.waitForFunction(() => document.querySelector('[data-analysis-preview-title]')?.textContent.endsWith(' | KGN Institute'));
    console.log('Brand passed.');
}

async function matrix(expected) {
    const urls = ['/', '/theme-qa-article', '/kategori', '/kategori/theme-qa', '/cari', '/cari?q=digital', '/topik', '/video', '/video/theme-qa-video', '/belajar', '/belajar/theme-qa-path', '/kelas', '/kelas/theme-qa-course', '/kelas/theme-qa-course/pelajaran/1', '/kuis/theme-qa-quiz', '/about', '/login', '/register', '/tidak-ada-halaman'];
    let checks = 0;
    // One server per width keeps the run short.
    await Promise.all([1440, 1024, 768, 390].map(async (width, index) => {
        const current = await context(bases[index % bases.length], width);
        const page = await current.newPage();
        for (const url of urls) {
            const where = `${expected} ${width} ${url}`;
            const response = await page.goto(url, { waitUntil: 'load' });
            assert.equal(response.status(), url === '/tidak-ada-halaman' ? 404 : 200, where);
            assert.equal(await page.locator('body.template-corporate-modern').count(), expected === 'classic' ? 0 : 1, where);
            await page.evaluate(async () => { document.querySelectorAll('img[loading=lazy]').forEach(image => { image.loading = 'eager'; }); await Promise.all([...document.images].map(image => image.complete || new Promise(done => { image.onload = image.onerror = done; }))); await Promise.all([...document.images].map(image => image.decode().catch(() => {}))); });
            const problems = await page.evaluate(() => {
                const shown = node => node.getClientRects().length > 0;
                const found = [];
                if (document.documentElement.scrollWidth > innerWidth) found.push('horizontal overflow');
                for (const image of document.images) if (image.currentSrc && !image.naturalWidth) found.push(`broken image ${image.currentSrc}`);
                if (document.querySelectorAll('h1').length !== 1) found.push('page needs one h1');
                if (!document.querySelector('link[rel=canonical]') || !document.title || !document.querySelector('meta[name=description]')?.content) found.push('SEO metadata');
                if (document.querySelectorAll('[data-visit-receipt]').length > 1) found.push('duplicate visit receipt');
                for (const selector of ['.cm-header-inner', '.cm-header-actions', '.cm-event', '.cm-cta', '.public-header-inner', '.public-footer-inner', '.cm-section-heading', '.cm-actions', '.cm-footer-inner']) for (const row of document.querySelectorAll(selector)) {
                    const boxes = [...row.children].filter(shown).map(node => node.getBoundingClientRect());
                    if (boxes.some((a, i) => boxes.slice(i + 1).some(b => Math.min(a.right, b.right) - Math.max(a.left, b.left) > 1 && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 1))) found.push(`overlap in ${selector}`);
                }
                for (const node of document.querySelectorAll('.cm-nav, .cm-header a, .cm-button, h1')) if (shown(node) && node.scrollWidth > node.clientWidth + 1 && getComputedStyle(node).display !== 'inline') found.push(`clipped ${node.className || node.tagName}`);
                return found;
            });
            assert.deepEqual(problems, [], where);
            checks++;
            if ([1440, 390].includes(width) && ['/', '/theme-qa-article', '/kategori/theme-qa', '/kelas', '/login', '/tidak-ada-halaman'].includes(url)) await page.screenshot({ path: `${out}/${expected}-${width}-${url === '/' ? 'home' : url.split('/').filter(Boolean).join('-')}.png`, fullPage: true });
        }
        // Navigation, mobile menu and featured slider.
        await page.goto('/');
        if (await page.locator('.public-menu-toggle').isVisible()) {
            await page.locator('.public-menu-toggle').click();
            await page.locator('#public-mobile-menu').waitFor({ state: 'visible' });
            if (width === 390) await page.screenshot({ path: `${out}/${expected}-390-menu.png` });
            await page.locator('#public-mobile-menu a[href="/kelas"]').click();
        } else await page.locator('nav[aria-label="Navigasi utama"] a[href="/kelas"]').click();
        await page.waitForURL('**/kelas');
        await page.goBack();
        await page.locator('.swiper-initialized').waitFor();
        await page.locator('[data-featured-next]').click();
        await page.locator('.swiper-slide-active[aria-label^="2 "]').waitFor();
        const link = page.locator('.swiper-slide-active h3 a');
        const target = new URL(await link.getAttribute('href')).pathname;
        await page.waitForTimeout(700);
        await link.click();
        await page.waitForURL(`**${target}`);
        // Every distinct link in the homepage body resolves.
        if (width === 1440) {
            await page.goto('/');
            const links = await page.evaluate(() => [...new Set([...document.querySelectorAll('main a[href], footer a[href]')].map(node => node.href).filter(href => href.startsWith(location.origin)))]);
            for (const href of links) assert.equal((await current.request.get(href)).status(), 200, `link ${href}`);
        }
        await current.close();
    }));
    console.log(`${expected}: ${checks} page/viewport checks passed.`);
}

try {
    const mode = process.argv[2] || 'flow';
    if (mode === 'flow') await flow();
    else if (mode === 'settings') await settings();
    else if (mode === 'brand') await brand();
    else await matrix(mode.split(':')[1]);
    assert.deepEqual(errors, [], 'no browser errors');
} catch (error) {
    console.error(error.message, errors);
    process.exitCode = 1;
} finally {
    await browser.close();
}
