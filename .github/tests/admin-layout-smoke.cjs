const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({ headless: true, args: ['--no-sandbox'] });
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));

  for (const width of [1440, 1280, 1180, 1024, 981, 980, 900, 720, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    await page.goto('file://' + process.cwd() + '/.github/tests/admin-layout-fixture.html');
    await page.waitForTimeout(60);
    if (width === 1440) await page.screenshot({ path: '.github/tests/admin-desktop.png', fullPage: false });
    if (width === 390) await page.screenshot({ path: '.github/tests/admin-mobile.png', fullPage: true });

    const state = await page.evaluate(() => {
      const get = selector => document.querySelector(selector);
      const rect = element => {
        const box = element.getBoundingClientRect();
        return { left: box.left, right: box.right, width: box.width };
      };
      const item = get('.item-block');
      const itemStyle = getComputedStyle(item);
      const overflow = [...document.querySelectorAll('#cpApp *')]
        .map(element => ({
          tag: element.tagName,
          cls: typeof element.className === 'string' ? element.className : '',
          right: element.getBoundingClientRect().right
        }))
        .filter(element => element.right > innerWidth + 1)
        .slice(0, 8);

      return {
        viewport: innerWidth,
        documentWidth: document.documentElement.scrollWidth,
        bodyWidth: document.body.scrollWidth,
        sidebar: rect(get('.cp-sidebar')),
        main: rect(get('.cp-main')),
        content: rect(get('.cp-content')),
        adminMain: rect(get('.admin-main')),
        adminPadding: getComputedStyle(get('.admin-main')).paddingLeft,
        itemBackground: itemStyle.backgroundColor,
        itemBorders: ['Top', 'Right', 'Bottom', 'Left'].map(side => itemStyle['border' + side + 'Width']),
        overflow
      };
    });

    if (state.documentWidth > width + 1 || state.bodyWidth > width + 1 || state.overflow.length) {
      throw new Error('Horizontal overflow at ' + width + 'px: ' + JSON.stringify(state));
    }

    if (width > 980 && Math.abs(state.main.left - state.sidebar.width) > 2) {
      throw new Error('Desktop rail alignment failed at ' + width + 'px: ' + JSON.stringify(state));
    }

    if (state.adminPadding !== '0px') {
      throw new Error('Duplicate content gutter remains at ' + width + 'px: ' + state.adminPadding);
    }

    const fontControl = await page.locator('.rich-select-control.rich-select-font-control').boundingBox();
    const fontLabel = await page.locator('.rich-select-trigger.rich-select-font').boundingBox();
    if (!fontControl || !fontLabel || fontControl.width < 110 || fontLabel.width < 110) {
      throw new Error('Rich editor font selector collapsed at ' + width + 'px: ' + JSON.stringify({ fontControl, fontLabel }));
    }

    if (state.itemBorders[0] !== '0px' || state.itemBorders[1] !== '0px' || state.itemBorders[3] !== '0px') {
      throw new Error('Nested item still has a framed border at ' + width + 'px: ' + JSON.stringify(state.itemBorders));
    }

    if (width <= 980) {
      await page.locator('#cpMenuToggle').click();
      await page.waitForTimeout(450);
      const left = await page.locator('.cp-sidebar').evaluate(element => element.getBoundingClientRect().left);
      if (Math.abs(left) > 6) throw new Error('Mobile drawer failed at ' + width + 'px; left=' + left);
    }

    console.log('PASS viewport ' + width + 'px');
  }

  if (errors.length) throw new Error('Browser errors: ' + errors.join('; '));
  await browser.close();
})().catch(error => {
  console.error(error);
  process.exit(1);
});
