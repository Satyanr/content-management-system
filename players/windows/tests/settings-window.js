export async function settingsPage(application) {
    const url = 'signage://app/settings.html';
    const pages = application.windows();
    const loaded = pages.find(page => page.url() === url);
    if (loaded) return loaded;
    const waitForUrl = page => page.waitForURL(url, { timeout: 10000 }).then(() => page);
    return Promise.any([
        ...pages.map(waitForUrl),
        application.waitForEvent('window', {
            predicate: page => waitForUrl(page).then(() => true, () => false),
            timeout: 10000,
        }),
    ]);
}
