// Render WordPress under the local demo brand's allowed parent origin.
// All calendar requests, including mutations, go to the loopback demo only.
const assert = require('node:assert/strict');
module.exports = async function booking(page, base, capture) {
  const parent = 'https://suggestapi.com';
  const site = 'https://demo.meetcal.ai';
  const source = page.url();
  const local = 'http://127.0.0.1:8801';
  await page.route(parent + '/**', async route => {
    const response = await route.fetch({url: route.request().url().replace(parent, base), maxRedirects:0});
    if (route.request().resourceType() !== 'document') return route.fulfill({response});
    const html = (await response.text()).replaceAll(base,parent).replaceAll(encodeURIComponent(base), encodeURIComponent(parent));
    return route.fulfill({response, body:html});
  });
  await page.route(site + '/**', async route => {
    const url = new URL(route.request().url());
    url.searchParams.set('brand','suggestapi');
    const response = await route.fetch({url: local + url.pathname + url.search,
      headers: {origin:local, 'content-type':'application/json'}, maxRedirects:0});
    if (url.pathname.startsWith('/api/')) {
      const body = (await response.text()).replaceAll(local,site);
      return route.fulfill({response, body});
    }
    return route.fulfill({response});
  });
  page.on('pageerror', err => console.log(err.message));
  page.on('console', msg => { if(msg.type()==='error') console.log(msg.text().slice(0,180)); });
  await page.setViewportSize({width:1280,height:1240});
  await page.goto(source.replace(base,parent));
  const frame = page.frameLocator('iframe.meetcal-calendar');
  const slot = frame.locator('[data-time]').first();
  await slot.waitFor();
  assert.match(await frame.locator('.durations button.on').innerText(), /15/);
  assert.doesNotMatch(await frame.locator('footer').innerText(), /Local demo|Chris Boothe/);
  const expanded = frame.locator('#display-options[open] summary');
  if (await expanded.count()) await expanded.click();
  await page.evaluate(() => document.fonts.ready);
  await page.locator('iframe.meetcal-calendar').scrollIntoViewIfNeeded();
  const box = await page.locator('iframe.meetcal-calendar').boundingBox();
  assert.ok((await page.locator('.meetcal-link').boundingBox()).y >= box.y + box.height);
  if (capture) await page.screenshot({path:'wporg-assets/screenshot-1.png'});
  await slot.click();
  await frame.locator('[name=name]').waitFor();
  if (capture) await page.screenshot({path:'wporg-assets/screenshot-4.png'});
  await frame.locator('[name=name]').fill('Sample');
  await frame.locator('[name=email]').fill('test@example.com');
  await frame.locator('form button').click();
  await frame.locator('#move').click();
  await slot.click();
  await frame.locator('form button').click();
  await frame.locator('#cancel').click();
  await frame.getByText('Confirm cancellation').click();
  await frame.getByText('Meeting cancelled').first().waitFor();
  assert.equal(page.url(),source.replace(base,parent));
  console.log('PASS sandboxed local booking, rescheduling and cancellation');
};
