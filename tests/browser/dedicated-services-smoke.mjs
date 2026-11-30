import { chromium } from 'playwright';
import assert from 'node:assert/strict';
import http from 'node:http';
import { execFileSync } from 'node:child_process';

const web='http://pickle-web.test';
const app='http://pickle-app.test';
const book='http://pickle-book.test';
const slug='pickleball-lite-courts';
const browser=await chromium.launch({headless:true,args:[
    '--no-proxy-server',
    '--host-resolver-rules=MAP pickle-web.test 127.0.0.1:8001, MAP pickle-app.test 127.0.0.1:8002, MAP pickle-book.test 127.0.0.1:8003',
]});
const context=await browser.newContext({viewport:{width:1440,height:900}});
const page=await context.newPage();

async function assertRoboto(page) {
    const font = await page.evaluate(async () => {
        const faces = await document.fonts.load('500 16px Roboto', 'Pickle Lite ₱');
        await document.fonts.ready;
        return {
            root: getComputedStyle(document.documentElement).fontFamily.split(',')[0].replace(/["']/g, '').trim(),
            loaded: faces.some(face => face.status === 'loaded' && face.family.replace(/["']/g, '') === 'Roboto'),
        };
    });
    assert.equal(font.root, 'Roboto');
    assert.equal(font.loaded, true, 'Self-hosted Roboto must load successfully');
}

function status(port,host,path='/') {
    return new Promise((resolve,reject)=>{
        const req=http.request({host:'127.0.0.1',port,path,headers:{Host:host}},res=>{
            res.resume(); resolve(res.statusCode);
        });
        req.on('error',reject); req.end();
    });
}
try {
    assert.equal(await status(8001,'pickle-app.test','/login'),404);
    assert.equal(await status(8002,'pickle-book.test','/'+slug),404);
    assert.equal(await status(8003,'pickle-app.test','/login'),404);
    assert.equal(await status(8003,'pickle-web.test'),404);
    await page.goto(web);
    await assertRoboto(page);
    assert.ok(await page.evaluate(async () => (await document.fonts.load('italic 400 16px Roboto')).some(face => face.status==='loaded' && face.style==='italic')), 'Italic Roboto loads from the same origin');
    await page.getByRole('heading',{name:'More games. Less admin work.'}).waitFor();
    const marketingLogo=page.locator('.site-logo [data-platform-brand="primary"]');
    await marketingLogo.evaluate(img=>img.decode());
    assert.ok((await marketingLogo.getAttribute('src')).includes('pickle-lite-horizontal-primary.svg'));
    assert.equal(await page.locator('link[rel="icon"]').getAttribute('href'),'/favicon.svg?v=court1');
    const heroImage=page.locator('.product-hero-visual img');
    await heroImage.evaluate(img=>img.decode());
    assert.equal(await heroImage.isVisible(),true);
    assert.equal(await heroImage.evaluate(img=>img.naturalWidth),1040);
    const heroCopy=page.locator('.product-hero .site-hero-copy');
    const desktopCopy=await heroCopy.boundingBox(), desktopImage=await heroImage.boundingBox();
    assert.ok(desktopImage.x>=desktopCopy.x+desktopCopy.width-1,'Hero image sits to the right on desktop');
    await page.setViewportSize({width:320,height:740});
    await page.waitForFunction(()=>document.documentElement.scrollWidth<=innerWidth+1);
    const mobileCopy=await heroCopy.boundingBox(), mobileImage=await heroImage.boundingBox();
    assert.ok(mobileImage.y>=mobileCopy.y+mobileCopy.height-1,'Hero image stacks below the CTA on mobile');
    assert.ok(mobileImage.x>=0 && mobileImage.x+mobileImage.width<=321,'Hero image stays inside the mobile viewport');
    await page.setViewportSize({width:1440,height:900});
    await page.locator('.site-navigation nav').getByRole('link',{name:'Sign in'}).click();
    await page.waitForURL(app+'/login');
    await page.getByRole('heading',{name:'Welcome back'}).waitFor();
    await assertRoboto(page);
    assert.equal(await page.locator('.auth-aside').isVisible(),true);
    await page.locator('.auth-aside [data-platform-brand="reverse"]').evaluate(img=>img.decode());
    await page.setViewportSize({width:390,height:844});
    await page.locator('.auth-mobile-brand [data-platform-brand="primary"]').waitFor();
    assert.equal(await page.locator('.auth-aside').isVisible(),false);
    await page.locator('.auth-mobile-brand [data-platform-brand="primary"]').evaluate(img=>img.decode());
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth));
    await page.getByLabel('Email address',{exact:true}).fill('browser-calendar@example.test');
    const password=page.getByLabel('Password',{exact:true});
    await password.fill('wrong-password');
    await page.getByRole('button',{name:'Show password',exact:true}).click();
    assert.equal(await password.getAttribute('type'),'text');
    await page.getByRole('button',{name:'Hide password',exact:true}).click();
    assert.equal(await password.getAttribute('type'),'password');
    await page.getByRole('button',{name:'Sign in',exact:true}).click();
    await page.getByRole('alert').filter({hasText:'The email or password is incorrect.'}).waitFor();
    assert.equal(await page.getByLabel('Email address',{exact:true}).inputValue(),'browser-calendar@example.test');
    await page.getByLabel('Password',{exact:true}).fill('browser-test-password-123');
    await page.getByLabel('Remember me',{exact:true}).check();
    await page.getByRole('button',{name:'Sign in',exact:true}).click();
    await page.waitForURL(app+'/venues/'+slug+'/calendar');
    await page.setViewportSize({width:1440,height:900});
    const navigation = page.locator('#workspace-navigation');
    await assertRoboto(page);
    assert.equal(await navigation.isVisible(),true);
    assert.equal(await navigation.locator('[data-nav-context]').getAttribute('data-nav-context'),'venue');
    assert.deepEqual(await navigation.locator('.workspace-nav-caption').allTextContents(),['Operations','Online booking','Membership','Administration']);
    assert.equal(await navigation.locator('[data-nav-item="calendar"]').getAttribute('aria-current'),'page');
    assert.equal(await navigation.locator('[data-nav-item^="platform-"]').count(),0);
    const settingsGear=navigation.locator('[data-nav-item="venue-settings"] > svg');
    const checkSettingsGear=async()=>{
        assert.equal(await settingsGear.isVisible(),true);
        const bounds=await settingsGear.evaluate(svg=>{
            const box=svg.querySelector('path').getBBox();
            const center=svg.querySelector('circle');
            const stroke=parseFloat(getComputedStyle(svg).strokeWidth);
            return {x:box.x,y:box.y,w:box.width,h:box.height,cx:Number(center.getAttribute('cx')),cy:Number(center.getAttribute('cy')),stroke};
        });
        assert.ok(bounds.x-bounds.stroke/2>=0 && bounds.y-bounds.stroke/2>=0 && bounds.x+bounds.w+bounds.stroke/2<=24 && bounds.y+bounds.h+bounds.stroke/2<=24,'Settings gear stays within its viewBox');
        assert.ok(Math.abs(bounds.x+bounds.w/2-bounds.cx)<0.01 && Math.abs(bounds.y+bounds.h/2-bounds.cy)<0.01,'Settings gear and center hole are aligned');
    };
    await checkSettingsGear();
    const switchTrigger=page.locator('.site-header [data-workspace-switch-open]');
    assert.equal(await page.locator('[data-workspace-switch-open]').count(),1);
    assert.equal(await navigation.locator('.workspace-navigation-top').isVisible(),false);
    assert.equal(await navigation.locator('[data-workspace-switch-open]').count(),0);
    const switchDialog=page.getByRole('dialog',{name:'Switch workspace',exact:true});
    await switchTrigger.click();
    await switchDialog.waitFor();
    assert.equal(await switchDialog.locator('[data-workspace-choice="'+slug+'"]').getAttribute('aria-current'),'true');
    assert.equal(await switchDialog.locator('[data-workspace-choice="platform"]').count(),0);
    await page.keyboard.press('Escape');
    await switchDialog.waitFor({state:'hidden'});
    assert.equal(await switchTrigger.evaluate(el=>el===document.activeElement),true);
    await page.getByRole('button',{name:'Toggle navigation'}).click();
    assert.ok(await page.locator('body').evaluate(el=>el.classList.contains('workspace-collapsed')));
    assert.ok(await navigation.getByRole('link',{name:'Calendar',exact:true}).isVisible());
    await checkSettingsGear();
    assert.ok(await switchTrigger.locator('.workspace-venue-logo').isVisible(),'Collapsed switcher retains its icon or logo');
    await switchTrigger.click();
    await switchDialog.waitFor();
    await switchDialog.getByRole('button',{name:'Close workspace switcher'}).click();
    await switchDialog.waitFor({state:'hidden'});
    await page.getByRole('button',{name:'Toggle navigation'}).click();
    assert.equal(await page.locator('[data-mobile-navigation]').isVisible(),false);
    await page.setViewportSize({width:320,height:740});
    await page.waitForFunction(()=>getComputedStyle(document.querySelector('#workspace-navigation')).visibility==='hidden');
    const mobileNav=page.locator('[data-mobile-navigation]');
    const more=mobileNav.locator('[data-mobile-more]');
    await mobileNav.waitFor();
    assert.deepEqual(await mobileNav.locator('.workspace-tab > span:last-child').allTextContents().then(items=>items.map(s=>s.trim())),['Calendar','Open Play','Alerts','More']);
    assert.equal(await mobileNav.locator('[data-mobile-tab="calendar"]').getAttribute('aria-current'),'page');
    const bar=await mobileNav.boundingBox();
    assert.ok(bar && Math.abs(bar.y+bar.height-740)<2 && bar.width<=320);
    for(const tab of await mobileNav.locator('.workspace-tab').all()){const box=await tab.boundingBox();assert.ok(box && box.width>=48 && box.height>=48);}
    assert.equal(await page.getByRole('button',{name:'Toggle navigation'}).isVisible(),false);
    await switchTrigger.click();
    await switchDialog.waitFor();
    await switchDialog.getByRole('button',{name:'Close workspace switcher'}).click();
    await switchDialog.waitFor({state:'hidden'});
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Mobile management page must not overflow');
    await more.click();
    await navigation.waitFor({state:'visible'});
    await navigation.evaluate(el=>Promise.all(el.getAnimations().map(a=>a.finished.catch(()=>{}))));
    const sheetBounds=await navigation.boundingBox();
    assert.ok(sheetBounds && sheetBounds.width<=320 && sheetBounds.y>=0 && Math.abs(sheetBounds.y+sheetBounds.height-bar.y)<2,'More sheet must fit above the tab bar');
    assert.equal(await more.getAttribute('aria-expanded'),'true');
    await checkSettingsGear();
    assert.ok(await page.locator('body').evaluate(el=>el.classList.contains('workspace-open')));
    await switchTrigger.click();
    await switchDialog.waitFor();
    const switchBounds=await switchDialog.boundingBox();
    assert.ok(switchBounds && switchBounds.x>=0 && switchBounds.x+switchBounds.width<=320 && switchBounds.y+switchBounds.height<=740);
    await page.keyboard.press('Escape');
    await switchDialog.waitFor({state:'hidden'});
    assert.ok(await page.locator('body').evaluate(el=>el.classList.contains('workspace-open')));
    await mobileNav.getByRole('link',{name:'Open Play',exact:true}).click();
    await page.waitForURL(app+'/venues/'+slug+'/open-play');
    await page.waitForFunction(()=>!document.body.classList.contains('workspace-open'));
    assert.equal(await mobileNav.locator('[data-mobile-tab="open-play"]').getAttribute('aria-current'),'page');
    await page.goto(app+'/venues/'+slug+'/calendar');
    await more.click();
    await navigation.getByRole('link',{name:'Booking setup',exact:true}).click();
    await page.waitForURL(app+'/venues/'+slug+'/booking-setup');
    assert.equal(await more.getAttribute('aria-current'),'true');
    await page.goto(app+'/venues/'+slug+'/calendar');
    await more.click();
    await page.keyboard.press('Escape');
    await page.waitForFunction(()=>!document.body.classList.contains('workspace-open'));
    // Seed only this isolated CI database with two unread items.
    execFileSync('php',['artisan','tinker','--execute='+[
        '$venue=App\\Models\\Venue::where("slug","pickleball-lite-courts")->firstOrFail();',
        'App\\Services\\VenueNotifications::emit($venue,"booking","drawer-one","Drawer test booking","Court booking received");',
        'App\\Services\\VenueNotifications::emit($venue,"payment","drawer-two","Drawer test payment","Payment received");',
    ].join(' ')],{stdio:'pipe'});
    const calendarUrl=page.url();
    const mobileAlerts=mobileNav.locator('[data-mobile-tab="alerts"]');
    await mobileAlerts.click();
    const drawer=page.getByRole('dialog',{name:'Notifications',exact:true});
    await drawer.waitFor();
    await drawer.getByText('Drawer test booking',{exact:true}).waitFor();
    await page.waitForFunction(()=>!document.querySelector('.workspace-mobile-alerts [data-unread-count]').hidden);
    assert.equal(page.url(),calendarUrl);
    await drawer.evaluate(el=>Promise.all(el.getAnimations().map(animation=>animation.finished.catch(()=>{}))));
    const drawerBounds=await drawer.boundingBox();
    assert.ok(drawerBounds && drawerBounds.x>=0 && drawerBounds.x+drawerBounds.width<=320 && drawerBounds.height<=741);
    await drawer.locator('[data-notification-record]').filter({hasText:'Drawer test booking'}).getByRole('button',{name:'Mark notification as read'}).click();
    await drawer.getByText('Notification marked as read.',{exact:true}).waitFor();
    assert.equal(await drawer.locator('[data-notification-record]').filter({hasText:'Drawer test booking'}).getByRole('button',{name:'Mark notification as read'}).count(),0);
    await drawer.getByRole('button',{name:'Mark all as read'}).click();
    await drawer.getByText('All notifications marked as read.',{exact:true}).waitFor();
    await page.waitForFunction(()=>[...document.querySelectorAll('[data-unread-count]')].every(el=>el.hidden));
    assert.equal(await drawer.locator('.notification-row.unread').count(),0);
    assert.equal(page.url(),calendarUrl);
    await drawer.getByRole('button',{name:'Close notifications'}).click();
    await drawer.waitFor({state:'hidden'});
    assert.equal(await mobileAlerts.evaluate(el=>el===document.activeElement),true);
    await page.setViewportSize({width:1440,height:900});
    await page.locator('.workspace-notifications').click();
    await drawer.getByText('Drawer test booking',{exact:true}).waitFor();
    await drawer.evaluate(el=>Promise.all(el.getAnimations().map(animation=>animation.finished.catch(()=>{}))));
    const desktopBounds=await drawer.boundingBox();
    assert.ok(desktopBounds && desktopBounds.width<=440 && Math.abs(desktopBounds.x+desktopBounds.width-1440)<2,'Drawer must be anchored to right edge');
    await page.keyboard.press('Escape');
    await drawer.waitFor({state:'hidden'});
    assert.equal(page.url(),calendarUrl);
    await page.locator('.workspace-bell').click();
    await drawer.getByText('Drawer test payment',{exact:true}).waitFor();
    await drawer.getByRole('link',{name:/View all notifications/}).click();
    await page.waitForURL(app+'/notifications');
    await page.getByRole('heading',{name:'Notification preferences'}).waitFor();
    console.log('Notification drawer passed: desktop and mobile, both entry points, read actions, badge sync, preserved calendar URL, close and preferences.');
    // Verify actual record navigation and the atomic read-on-View action.
    execFileSync('php',['artisan','tinker','--execute='+[
        '$venue=App\\Models\\Venue::where("slug","pickleball-lite-courts")->firstOrFail();',
        '$start=now()->addDay()->startOfHour();',
        '$booking=$venue->courts()->firstOrFail()->bookings()->create(["reference"=>(string)Illuminate\\Support\\Str::ulid(),"starts_at"=>$start,"ends_at"=>$start->copy()->addHour(),"customer_name"=>"Notification Court Player","customer_phone"=>"09171234567","total"=>40000,"source"=>"online","payment_token"=>Illuminate\\Support\\Str::random(48),"payment_qr_payload"=>"TEST","payment_messenger_url"=>"https://m.me/test","payment_expires_at"=>now()->addHour()]);',
        '$session=$venue->openPlaySessions()->create(["name"=>"Notification Open Play","starts_at"=>$start,"ends_at"=>$start->copy()->addHours(2),"capacity"=>24,"price"=>20000,"skill_level"=>"all"]);',
        '$player=$session->registrations()->create(["reference"=>(string)Illuminate\\Support\\Str::ulid(),"customer_name"=>"Notification Open Play Player","customer_phone"=>"09171234567","total"=>20000,"source"=>"online","payment_token"=>Illuminate\\Support\\Str::random(48),"payment_qr_payload"=>"TEST","payment_messenger_url"=>"https://m.me/test","payment_expires_at"=>now()->addHour()]);',
        'App\\Services\\VenueNotifications::emit($venue,"payment","booking-pending-".$booking->id,"Court review target","Review exact court reservation");',
        'App\\Services\\VenueNotifications::emit($venue,"payment","open-play-pending-".$player->id,"Open Play review target","Review exact player registration","open-play");',
    ].join(' ')],{stdio:'pipe'});
    await page.goto(app+'/notifications');
    await page.getByRole('button',{name:'Review payment: Court review target'}).click();
    await page.waitForURL(url=>url.pathname.endsWith('/calendar') && url.searchParams.get('action')==='booking');
    const bookingDialog=page.getByRole('dialog',{name:'Booking details'});
    await bookingDialog.getByText('Notification Court Player',{exact:true}).waitFor();
    assert.equal(await bookingDialog.locator('.calendar-verify').evaluate(el=>el.open),true);
    await page.waitForFunction(()=>[...document.querySelectorAll('[data-unread-count]')].some(el=>el.textContent==='1'&&!el.hidden));
    await page.keyboard.press('Escape');
    await bookingDialog.waitFor({state:'hidden'});
    await page.setViewportSize({width:320,height:740});
    await mobileAlerts.click();
    await drawer.getByRole('button',{name:'Review payment: Open Play review target'}).waitFor();
    assert.equal(await drawer.locator('[data-notification-record]').filter({hasText:'Court review target'}).getByRole('button',{name:'Mark notification as read'}).count(),0);
    await drawer.getByText('Open Play review target',{exact:true}).click();
    await page.waitForURL(url=>url.pathname.includes('/open-play/') && url.hash.startsWith('#registration-'));
    const focusedPlayer=page.locator('tr.notification-target');
    await focusedPlayer.getByText('Notification Open Play Player',{exact:true}).waitFor();
    assert.equal(await focusedPlayer.locator('details').first().evaluate(el=>el.open),true);
    await page.waitForFunction(()=>[...document.querySelectorAll('[data-unread-count]')].every(el=>el.hidden));
    await page.goto(app+'/notifications');
    assert.equal(await page.locator('.notification-row.unread').count(),0);
    console.log('Exact notification targets passed: full-page booking modal, mobile Open Play player, auto-opened payment forms and read-on-View.');

    await page.setViewportSize({width:1440,height:900});
    await page.goto(app+'/venues/'+slug+'/calendar');
    const website=page.locator('.site-header').getByRole('link',{name:'Venue website'});
    assert.equal(await website.getAttribute('href'),book+'/'+slug);
    // Test the new platform fallback without changing venue name or colors.
    await page.goto(book+'/'+slug);
    await assertRoboto(page);
    const fallback=page.locator('.site-navigation .site-logo [data-platform-brand="mark"]');
    await fallback.evaluate(img=>img.decode());
    assert.equal(await fallback.getAttribute('src'),'/favicon.svg?v=court1');
    assert.ok(await page.locator('.platform-powered-by').isVisible());
    await page.goto(book+'/'+slug+'/book');
    await assertRoboto(page);
    assert.equal(await page.locator('.site-navigation .site-logo [data-platform-brand="mark"]').getAttribute('src'),'/favicon.svg?v=court1');
    await page.goto(book);
    await page.locator('.platform-booking-brand [data-platform-brand="primary"]').evaluate(img=>img.decode());
    // Fixture-only uploaded venue logo. Use the same image endpoint on the
    // website and booking pages, and verify the browser can decode it.
    execFileSync('php',['artisan','tinker','--execute='+[
        '$venue=App\\Models\\Venue::where("slug","pickleball-lite-courts")->firstOrFail();',
        '$png="iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1sAAAAASUVORK5CYII=";',
        '$venue->media()->updateOrCreate(["kind"=>"logo"],["mime"=>"image/png","version"=>hash("sha256",base64_decode($png)),"content"=>$png]); $venue->update(["messenger_url"=>"https://www.facebook.com/messages/t/testcourts"]);',
    ].join(' ')],{stdio:'pipe'});
    await page.goto(book+'/'+slug);
    const venueLogo=await page.locator('.site-navigation .site-logo img').getAttribute('src');
    const venueName=await page.locator('.site-navigation .site-logo strong').textContent();
    assert.ok(venueLogo.startsWith(book+'/'+slug+'/branding/logo/'));
    await page.getByRole('heading',{name:'Your next game starts here.'}).waitFor();
    const messenger=page.getByRole('link',{name:'Message us',exact:true});
    assert.equal(await messenger.getAttribute('href'),'https://www.facebook.com/messages/t/testcourts');
    await page.setViewportSize({width:390,height:844});
    await page.waitForFunction(()=>document.querySelector('[data-messenger-mobile]')?.getAttribute('href')==='https://m.me/testcourts');
    await page.setViewportSize({width:1440,height:900});
    await page.waitForFunction(()=>document.querySelector('[data-messenger-mobile]')?.getAttribute('href')==='https://www.facebook.com/messages/t/testcourts');
    await page.locator('.site-navigation').getByRole('link',{name:'Book now'}).click();
    await page.waitForURL(book+'/'+slug+'/book');
    await page.getByRole('heading',{name:'What would you like to book?'}).waitFor();
    const publicHeader=page.locator('.public-booking-header');
    assert.equal(await page.locator('[data-mobile-navigation]').count(),0);
    assert.equal(await publicHeader.locator('.site-logo img').getAttribute('src'),venueLogo);
    assert.equal(await publicHeader.locator('.site-logo strong').textContent(),venueName);
    await publicHeader.locator('.site-logo img').evaluate(img=>img.decode());
    assert.equal(await publicHeader.locator('.site-logo').getAttribute('href'),book+'/'+slug);
    assert.equal(await publicHeader.getByRole('link',{name:'Rates',exact:true}).getAttribute('href'),book+'/'+slug+'#rates');
    assert.equal(await publicHeader.getByRole('link',{name:'Open Play',exact:true}).getAttribute('href'),book+'/'+slug+'/open-play');
    await page.setViewportSize({width:320,height:740});
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Mobile booking header must not overflow');
    const publicMenu=publicHeader.locator('#venue-site-navigation');
    const publicMenuToggle=publicHeader.locator('[data-venue-menu-toggle]');
    await publicMenuToggle.waitFor();
    assert.equal(await publicMenu.isVisible(),false);
    await publicMenuToggle.click();
    await publicHeader.getByRole('link',{name:'Home',exact:true}).click();
    await page.waitForURL(book+'/'+slug);
    await page.locator('.site-navigation').getByRole('link',{name:'Book now',exact:true}).click();
    await page.waitForURL(book+'/'+slug+'/book');
    await page.getByRole('link',{name:/Book a court/}).click();
    await page.getByRole('heading',{name:'When do you want to play?'}).waitFor();
    assert.equal(await publicHeader.locator('.site-logo img').getAttribute('src'),venueLogo);
    await publicMenuToggle.click();
    await publicHeader.getByRole('link',{name:'Open Play',exact:true}).click();
    await page.waitForURL(book+'/'+slug+'/open-play');
    await publicMenuToggle.waitFor();
    assert.equal(await publicMenu.isVisible(),false);
    await publicMenuToggle.click();
    assert.equal(await publicHeader.getByRole('link',{name:'Open Play',exact:true}).getAttribute('aria-current'),'page');
    await page.keyboard.press('Escape');
    assert.equal(await publicHeader.locator('.site-logo img').getAttribute('src'),venueLogo);
    await page.setViewportSize({width:1440,height:900});
    console.log('Public booking header passed: uploaded venue logo, correct venue-scoped navigation, mobile fit, court booking and Open Play.');
    const cookies=await context.cookies();
    assert.ok(cookies.some(c=>c.name.startsWith('remember_web_')&&c.domain==='pickle-app.test'&&c.httpOnly&&c.expires>0));
    assert.ok(!cookies.some(c=>c.name.startsWith('remember_web_')&&c.domain!=='pickle-app.test'));
    for(const [domain,name] of [['pickle-web.test','pickle_web_session'],['pickle-app.test','pickle_app_test_session'],['pickle-book.test','pickle_book_session']]) {
        assert.ok(cookies.some(c=>c.name===name&&c.domain===domain&&c.httpOnly), 'Missing host-only session cookie for '+domain);
        assert.ok(!cookies.some(c=>c.name===name&&c.domain!==domain), 'Session cookie leaked across service hosts');
    }
    await page.goto(app);
    await page.waitForURL(app+'/venues/'+slug+'/calendar');
    // Enable rewards for this isolated test venue, then verify the compact header widget.
    execFileSync('php',['artisan','tinker','--execute='+[
        '$venue=App\\Models\\Venue::where("slug","pickleball-lite-courts")->firstOrFail();',
        'Illuminate\\Support\\Facades\\DB::table("venue_subscriptions")->where("venue_id",$venue->id)->update(["status"=>"active","renewal_date"=>now()->addYear()->toDateString()]);',
    ].join(' ')],{stdio:'pipe'});
    await page.reload();
    const rewards=page.locator('.site-header .rewards-widget');
    const rewardsDrawer=page.getByRole('dialog',{name:'Pickle Lite Rewards',exact:true});
    await rewards.waitFor();
    assert.equal(await page.locator('main .rewards-widget').count(),0);
    assert.equal(await page.locator('.rewards-widget').count(),1);
    assert.ok(await rewards.evaluate(el=>el.getBoundingClientRect().height<=48),'Desktop reward widget fits the existing header');
    await rewards.click();
    await rewardsDrawer.waitFor();
    await rewardsDrawer.getByRole('button',{name:'Close rewards'}).click();
    await rewardsDrawer.waitFor({state:'hidden'});
    assert.equal(await rewards.evaluate(el=>el===document.activeElement),true);
    await page.setViewportSize({width:320,height:740});
    await rewards.waitFor();
    const rewardBounds=await rewards.boundingBox();
    assert.ok(rewardBounds && rewardBounds.x>=0 && rewardBounds.x+rewardBounds.width<=320 && rewardBounds.height>=44,'Compact mobile reward control is reachable');
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Rewards header must not cause horizontal overflow');
    await rewards.click();
    await rewardsDrawer.waitFor();
    await page.keyboard.press('Escape');
    await rewardsDrawer.waitFor({state:'hidden'});
    await page.setViewportSize({width:1440,height:900});
    const signedBrand=page.locator('.workspace-venue-brand');
    await signedBrand.waitFor();
    assert.equal(await signedBrand.locator('.workspace-brand-name').textContent(),venueName);
    assert.equal(await signedBrand.locator('img').getAttribute('src'),venueLogo);
    await signedBrand.locator('img').evaluate(img=>img.decode());
    assert.equal(await page.locator('img[src="'+venueLogo+'"]').count(),1);
    assert.equal(await signedBrand.getAttribute('aria-haspopup'),'dialog');
    assert.equal(await page.locator('link[rel="icon"]').getAttribute('href'),venueLogo);
    assert.equal(await signedBrand.getAttribute('href'),app+'/venues');
    await signedBrand.click();
    await switchDialog.waitFor();
    await page.keyboard.press('Escape');
    await switchDialog.waitFor({state:'hidden'});
    assert.equal(await signedBrand.evaluate(el=>el===document.activeElement),true);
    for(const label of ['Previous day','Next day','Refresh calendar','New']) {
        const control=page.locator('[aria-label="'+label+'"]').or(page.getByRole('link',{name:label,exact:true})).first();
        const icon=control.locator('svg.booking-icon');
        assert.ok(await icon.evaluate(el=>el.querySelector('path,rect,circle,line,polyline')!==null && el.getBBox().width>0 && el.getBBox().height>0),'Missing inline icon: '+label);
    }
    await page.setViewportSize({width:320,height:740});
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Mobile workspace branding must not overflow');
    await page.setViewportSize({width:1440,height:900});
    await switchTrigger.click();
    await switchDialog.getByRole('link',{name:/My venues/}).click();
    await page.waitForURL(app+'/venues');
    await page.getByRole('link',{name:/Manage venue/}).waitFor();
    assert.equal(await navigation.locator('[data-nav-context]').getAttribute('data-nav-context'),'account');
    assert.equal(await navigation.locator('[data-nav-item="calendar"]').count(),0);
    await switchTrigger.click();
    await switchDialog.locator('[data-workspace-choice="'+slug+'"]').click();
    await page.waitForURL(app+'/venues/'+slug+'/calendar');
    await page.goto(app+'/venues');
    console.log('Grouped navigation passed: active routes, context isolation, collapsed and mobile switcher, venue selection, and mobile navigation dismissal.');
    assert.equal(await page.locator('.workspace-venue-brand').count(),0);
    assert.equal(await page.locator('.site-header .brand').textContent().then(s=>s.trim()),'Pickle Lite');
    await page.locator('.site-header .brand [data-platform-brand="primary"]').evaluate(img=>img.decode());
    assert.equal(await page.locator('link[rel="icon"]').getAttribute('href'),'/favicon.svg?v=court1');
    console.log('Signed-in venue branding passed: logo, name, favicon, sidebar, mobile fit, platform branding isolation, and inline calendar icons.');
    const signOut=page.locator('[data-sign-out-open]');
    const confirmation=page.getByRole('dialog',{name:'Sign out?'});
    const venuesUrl=page.url();
    let logoutPosts=0;
    page.on('request',request=>{if(request.method()==='POST' && request.url()===app+'/logout')logoutPosts++;});
    await signOut.click();
    await confirmation.waitFor();
    assert.equal(await page.locator('[data-sign-out-cancel]').evaluate(el=>el===document.activeElement),true);
    await confirmation.getByRole('button',{name:'Cancel',exact:true}).click();
    await confirmation.waitFor({state:'hidden'});
    assert.equal(page.url(),venuesUrl);
    assert.equal(logoutPosts,0);
    assert.equal(await signOut.evaluate(el=>el===document.activeElement),true);
    await signOut.click();
    await confirmation.waitFor();
    await page.keyboard.press('Escape');
    await confirmation.waitFor({state:'hidden'});
    assert.equal(logoutPosts,0);
    await page.setViewportSize({width:320,height:740});
    await more.click();
    await signOut.click();
    await confirmation.waitFor();
    const bounds=await confirmation.boundingBox();
    assert.ok(bounds && bounds.x>=0 && bounds.x+bounds.width<=320 && bounds.y>=0 && bounds.y+bounds.height<=740);
    await confirmation.getByRole('button',{name:'Cancel',exact:true}).click();
    await confirmation.waitFor({state:'hidden'});
    await signOut.click();
    await confirmation.getByRole('button',{name:'Sign out',exact:true}).click();
    await page.waitForURL(app+'/login');
    assert.equal(logoutPosts,1);
    await page.goto(app+'/venues');
    await page.waitForURL(app+'/login');
    console.log('Sign-out confirmation passed on desktop and mobile, including cancel, Escape, focus restoration and session invalidation.');
    console.log('Three dedicated service browser checks passed: responsive login, password visibility, invalid credentials, remember me, direct venue redirect, public booking and isolated cookies.');
} finally {
    await browser.close();
}
