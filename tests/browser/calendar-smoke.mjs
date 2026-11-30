import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const browser = await chromium.launch({headless: true});
const page = await browser.newPage({viewport: {width: 1440, height: 900}});
const errors = [];
page.on('pageerror', error => errors.push(error.message));
const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0, 10);
const base = 'http://127.0.0.1:8000';
try {
    await page.goto(base + '/staff/login');
    await page.getByLabel('Email').fill('browser-calendar@example.test');
    await page.getByLabel('Password',{exact:true}).fill('browser-test-password-123');
    await page.getByRole('button', {name:'Sign in'}).click();
    await page.waitForURL('**/staff/calendar');
    await page.goto(base + '/staff/calendar?date=' + tomorrow);
    const dialog = page.locator('#calendar-dialog');
    const grid = page.locator('[data-calendar-grid]');
    const slot = page.locator('[data-calendar-key="slot-1-10:00"]');
    await slot.waitFor();
    assert.equal(await slot.evaluate(el => el.classList.contains('calendar-cell')), true, 'The whole cell is the link');
    await slot.scrollIntoViewIfNeeded();
    await page.mouse.move(10, 10);
    const baseColor = await slot.evaluate(el => getComputedStyle(el).backgroundColor);
    await slot.hover({position:{x:8,y:6}});
    const hoverColor = await slot.evaluate(el => getComputedStyle(el).backgroundColor);
    assert.notEqual(hoverColor, baseColor, 'Available cell must change color on hover');
    assert.equal(await slot.evaluate(el => getComputedStyle(el).cursor), 'pointer');
    await slot.click({position:{x:8,y:6}});
    await dialog.getByRole('heading', {name:'What would you like to add?'}).waitFor();
    assert.match(await dialog.locator('.calendar-slot-selection').innerText(), /10:00 AM/);
    for (const [choice, heading] of [['Open Play','Create Open Play'], ['Block time','Block court time']]) {
        await dialog.getByRole('link', {name:new RegExp(choice)}).click();
        await dialog.getByRole('heading', {name:heading}).waitFor();
        assert.equal(await dialog.locator('input[name="start"]').inputValue(), '10:00');
        assert.equal(await dialog.locator('input[name="date"]').inputValue(), tomorrow);
        if (choice === 'Open Play') {
            assert.equal(await dialog.locator('input[name="court_ids[]"][value="1"]').isChecked(), true);
        } else {
            assert.equal(await dialog.locator('select[name="court_id"]').inputValue(), '1');
        }
        await dialog.getByRole('link', {name:'Back',exact:true}).click();
        await dialog.getByRole('heading', {name:'What would you like to add?'}).waitFor();
    }
    await dialog.getByRole('link', {name:/Court booking/}).click();
    await dialog.getByRole('heading', {name:'Add a booking'}).waitFor();
    assert.equal(await dialog.locator('input[name="start"]').inputValue(), '10:00');
    assert.equal(await dialog.locator('select[name="court_id"]').inputValue(), '1');
    assert.equal(await dialog.locator('input[name="date"]').inputValue(), tomorrow);
    await dialog.getByLabel('Full name').fill('Browser Test Player');
    await dialog.getByLabel('Mobile number').fill('09170000000');
    await dialog.getByRole('button', {name:'Confirm booking'}).click();
    await page.waitForFunction(() => !document.querySelector('#calendar-dialog').open);
    await grid.locator('.calendar-event', {hasText:'Browser Test Player'}).waitFor();
    assert.equal(await slot.count(), 0);
    assert.equal(new URL(page.url()).searchParams.get('date'), tomorrow);
    await grid.locator('.calendar-event', {hasText:'Browser Test Player'}).click();
    await dialog.getByRole('heading', {name:'Booking details'}).waitFor();
    await dialog.getByRole('button', {name:'Mark paid'}).click();
    await page.waitForFunction(() => !document.querySelector('#calendar-dialog').open);
    await grid.locator('.calendar-event--paid', {hasText:'Browser Test Player'}).waitFor();

    await page.getByRole('link', {name:'List view', exact:true}).click();
    await page.waitForURL(url => url.searchParams.get('view') === 'list');
    assert.equal(new URL(page.url()).searchParams.get('date'), tomorrow);
    await grid.locator('.calendar-agenda-row.calendar-event--paid', {hasText:'Browser Test Player'}).waitFor();
    assert.equal(await page.getByRole('link', {name:'List view', exact:true}).getAttribute('aria-current'), 'true');
    await page.getByRole('button', {name:'Refresh calendar'}).click();
    await grid.locator('.calendar-agenda-row.calendar-event--paid', {hasText:'Browser Test Player'}).waitFor();
    await page.setViewportSize({width: 390, height: 844});
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), 'List view must fit on mobile');
    await grid.locator('.calendar-agenda-row.calendar-event--paid', {hasText:'Browser Test Player'}).click();
    await dialog.getByRole('heading', {name:'Booking details'}).waitFor();
    const bounds = await dialog.boundingBox();
    assert.ok(bounds && bounds.width <= 390 && bounds.y > 0, 'Mobile dialog must fit within the viewport');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), 'Page must not overflow horizontally');
    await dialog.getByText('Cancel booking', {exact:true}).click();
    await dialog.getByRole('button', {name:'Confirm cancellation'}).click();
    await page.waitForFunction(() => !document.querySelector('#calendar-dialog').open);
    await grid.getByText('Cancelled and expired bookings').waitFor();
    assert.equal(await grid.locator('.calendar-agenda-row', {hasText:'Browser Test Player'}).count(), 0);
    await page.getByRole('link', {name:'Calendar view', exact:true}).click();
    await page.waitForURL(url => url.searchParams.get('view') === 'calendar');
    assert.equal(new URL(page.url()).searchParams.get('date'), tomorrow);
    await slot.waitFor();
    await slot.click({position:{x:8,y:6}});
    await dialog.getByRole('heading', {name:'What would you like to add?'}).waitFor();
    assert.match(await dialog.locator('.calendar-slot-selection').innerText(), /10:00 AM/);
    await page.keyboard.press('Escape');
    await page.waitForFunction(() => !document.querySelector('#calendar-dialog').open);
    await page.getByRole('link', {name:'New',exact:true}).click();
    await dialog.getByRole('heading', {name:'What would you like to add?'}).waitFor();
    await page.keyboard.press('Escape');
    await page.waitForFunction(() => !document.querySelector('#calendar-dialog').open);
    const signOut=page.locator('[data-sign-out-open]');
    const confirmation=page.getByRole('dialog',{name:'Sign out?'});
    await signOut.click();
    await confirmation.waitFor();
    await confirmation.getByRole('button',{name:'Cancel',exact:true}).click();
    await confirmation.waitFor({state:'hidden'});
    await signOut.click();
    await confirmation.getByRole('button',{name:'Sign out',exact:true}).click();
    await page.waitForURL('**/staff/login');
    assert.deepEqual(errors, []);
    console.log('Calendar browser smoke passed: desktop create/mark paid, list toggle and refresh, mobile list cancellation, date preserved, dialog and slot refresh.');
} finally {
    await browser.close();
}
