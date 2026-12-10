const { contextBridge, ipcRenderer } = require('electron');
const invoke = (name, value) => ipcRenderer.invoke('player:' + name, value);
const subscribe = (name, callback) => {
    if (typeof callback !== 'function') throw new Error('callback_invalid');
    const listener = (_event, value) => callback(value);
    ipcRenderer.on('player:' + name, listener);
    return () => ipcRenderer.removeListener('player:' + name, listener);
};
const shared = { status: () => invoke('status'), onState: callback => subscribe('state', callback) };
const controls = location.pathname === '/settings.html' ? {
    activate: input => invoke('activate', input),
    unlock: pin => invoke('unlock', pin),
    sync: () => invoke('sync'),
    settings: input => invoke('settings', input),
    restart: () => invoke('restart'),
    closeSettings: () => invoke('close-settings'),
} : {
    applied: input => invoke('playback-applied', input),
    begin: input => invoke('playback-begin', input),
    checkpoint: input => invoke('playback-checkpoint', input),
    finish: input => invoke('playback-finish', input),
    reconnect: () => invoke('reconnect'),
    openSettings: () => invoke('open-settings'),
};
contextBridge.exposeInMainWorld('player', Object.freeze({ ...shared, ...controls }));
