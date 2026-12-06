const { chromium } = require('playwright');
(async () => {
    const browser = await chromium.launch({channel:'chrome',headless:true});
    const page = await browser.newPage({viewport:{width:1280,height:720}});
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => { if (['error','warning'].includes(message.type())) errors.push(message.text()); });
    try {
        await page.goto('http://127.0.0.1:5189/storage/framework/worker749-preview/index.html');
        const account=page.getByRole('button',{name:'Account'});
        await account.waitFor({timeout:8000});
        await page.screenshot({path:'/tmp/worker749-sidebar.png'});
        await account.click();
        await page.getByRole('menuitem',{name:'Sign out'}).waitFor();
        await page.screenshot({path:'/tmp/worker749-account.png'});
        await page.keyboard.press('Escape');
        await page.getByRole('button',{name:'Collapse sidebar'}).click();
        await account.click();
        await page.getByRole('menuitemradio',{name:'Dark'}).click();
        if (!(await page.locator('html').getAttribute('class')).includes('dark')) throw new Error('Dark scheme was not applied');
        await page.getByRole('button',{name:'Open projects'}).click();
        const dialog=page.getByRole('dialog',{name:'Projects'});
        const control=dialog.getByRole('radiogroup',{name:'Access to Journal'});
        if (!(await control.getByRole('radio',{name:'Worktree'}).isDisabled())) throw new Error('Worktree is available on a direct-only project');
        await control.getByRole('radio',{name:'Off'}).click();
        if (await control.getByRole('radio',{name:'Off'}).getAttribute('aria-checked') !== 'true') throw new Error('Off was not selected');
        await page.screenshot({path:'/tmp/worker749-projects.png'});
        console.log('The account menu, sign-out control, collapsed sidebar, dark scheme and project mode choices work in Chrome.');
    } finally {
        await browser.close();
        if (errors.length) {console.error(errors.join('\n'));process.exitCode=1;}
    }
})().catch(error => {console.error(error);process.exitCode=1;});
