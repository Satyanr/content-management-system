export function settingsPage(application) {
    return playerPage(application, 'settings.html');
}

export async function playerPage(application, file) {
    const url = 'signage://app/' + file;
    const pages = application.windows();
    const loaded = pages.find(page => page.url() === url);
    if (loaded) return loaded;
    const waitForUrl = page => page.waitForURL(url, { waitUntil: 'commit', timeout: 20000 }).then(() => page);
    return Promise.any([
        ...pages.map(waitForUrl),
        application.waitForEvent('window', {
            predicate: page => waitForUrl(page).then(() => true, () => false),
            timeout: 20000,
        }),
    ]);
}
