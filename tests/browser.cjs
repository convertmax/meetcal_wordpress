const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:8896';
const capture = process.env.CAPTURE === '1';

async function run(browser) {
  const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  page.setDefaultTimeout(8000);
  await page.route('**/*', route => new URL(route.request().url()).origin === base
    ? route.continue() : route.abort());
  await page.goto(base + '/wp-login.php');
  await page.fill('#user_login', 'localadmin');
  await page.fill('#user_pass', 'localtest');
  await page.click('#wp-submit');
  await page.waitForURL('**/wp-admin/**');
  await page.goto(base + '/wp-admin/options-general.php?page=meetcal');
  page.setDefaultTimeout(20000);
  const field = name => page.getByLabel(name, {exact:true});
  async function save() {
    await Promise.all([page.waitForNavigation(), page.click('#submit')]);
  }
  await field('Hostname 1').fill('https://meet.example.com/private');
  await save();
  await page.getByText(/Enter a hostname such as/).waitFor();
  await field('Hostname 1').fill('missing.invalid');
  await save();
  await page.getByText(/could not confirm/).waitFor();
  await field('Alias 1').fill('demo');
  await field('Hostname 1').fill('https://Demo.MeetCal.ai/');
  await save();
  assert.equal(await field('Hostname 1').inputValue(), 'demo.meetcal.ai');
  await field('Alias 2').fill('sales');
  await field('Hostname 2').fill('sales.example.com');
  await field('Default calendar 2').check();
  await save();
  assert.equal(await field('Hostname 2').inputValue(), 'sales.example.com');
  assert.ok(await field('Default calendar 2').isChecked());
  await page.goto(base + '/wp-admin/options-general.php?page=meetcal');
  if (capture) await page.screenshot({ path: 'wporg-assets/screenshot-2.png' });
  await page.context().clearCookies();
  await page.goto(base + '/?page_id=' + Number(process.argv[2]));
  assert.equal(await page.getByRole('link',{name:'Schedule a call'}).getAttribute('href'), 'https://sales.example.com/');
  assert.equal(await page.getByRole('link',{name:'Book a 15-minute demo'}).getAttribute('href'), 'https://demo.meetcal.ai/?duration=15');
  assert.equal(await page.locator('iframe.meetcal-calendar').count(), 0);
  if (capture) await page.screenshot({ path: 'wporg-assets/screenshot-3.png' });
  await page.goto(base + '/?page_id=' + Number(process.argv[3]));
  const frame = page.locator('iframe.meetcal-calendar');
  assert.equal(await frame.getAttribute('sandbox'), 'allow-scripts allow-forms allow-same-origin');
  assert.equal(new URL(await frame.getAttribute('src')).origin, 'https://demo.meetcal.ai');
  if (process.env.LOCAL_BOOKING === '1') await require('./booking.cjs')(page, base, capture);
  console.log('PASS settings validation, two calendars, default selection, HTTPS normalization and visitor view');
}
(async () => {
  const browser = await chromium.launch();
  try { await run(browser); } finally { await browser.close(); }
})();
