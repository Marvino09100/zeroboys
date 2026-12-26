'use strict';
const { app, BrowserWindow, Menu, dialog, ipcMain, net, session, shell } = require('electron');
const fs = require('fs');
const path = require('path');
const { pathToFileURL } = require('url');
const { normalizeUrl, isInside } = require('./address');

const SETUP = path.join(__dirname, 'setup.html');
const ICON = path.join(__dirname, 'icon.png');
const configFile = () => path.join(app.getPath('userData'), 'server.json');
let win = null;
let setup = null;
let server = null;

function readServer() {
  try {
    return normalizeUrl(JSON.parse(fs.readFileSync(configFile(), 'utf8')).url);
  } catch {
    return null; // Erster Start oder beschädigte Datei: Adresse neu abfragen
  }
}

function openExternal(url) {
  if (/^(https?|mailto|tel):/i.test(url)) shell.openExternal(url).catch(() => {});
}

const safePrefs = () => ({ contextIsolation: true, sandbox: true, nodeIntegration: false, webSecurity: true, devTools: !app.isPackaged });

/** Fenster dürfen nur Seiten des eingestellten Servers zeigen. */
function lock(contents) {
  const guard = (event, url) => {
    if (!isInside(url, server)) {
      event.preventDefault();
      openExternal(url);
    }
  };
  contents.on('will-navigate', guard);
  contents.on('will-redirect', guard);
  contents.setWindowOpenHandler(({ url }) => {
    if (isInside(url, server)) {
      return { action: 'allow', overrideBrowserWindowOptions: { icon: ICON, webPreferences: safePrefs() } };
    }
    openExternal(url);
    return { action: 'deny' };
  });
  contents.on('did-create-window', (child) => lock(child.webContents));
  // Ohne diese Abfrage ließe sich das Fenster bei ungespeicherten Eingaben kommentarlos nicht schließen.
  contents.on('will-prevent-unload', (event) => {
    const choice = dialog.showMessageBoxSync(BrowserWindow.fromWebContents(contents), {
      type: 'question', buttons: ['Weiter bearbeiten', 'Verwerfen'], defaultId: 0, cancelId: 0,
      title: 'Ungespeicherte Eingaben', message: 'Ihre Eingaben sind noch nicht gespeichert. Trotzdem verlassen?',
    });
    if (choice === 1) event.preventDefault();
  });
}

function openMain() {
  if (win) win.destroy();
  win = new BrowserWindow({ width: 1280, height: 860, minWidth: 480, minHeight: 500, show: false, icon: ICON, title: 'Werkstatt-Infosystem', webPreferences: safePrefs() });
  const current = win;
  lock(current.webContents);
  current.once('ready-to-show', () => { if (!current.isDestroyed()) current.show(); });
  current.webContents.on('did-fail-load', (_e, code, _desc, _url, mainFrame) => {
    if (!mainFrame || code === -3) return; // -3: vom Benutzer abgebrochen
    openSetup('Der Server ist nicht erreichbar. Prüfen Sie die Internetverbindung und die Adresse.');
    current.destroy();
  });
  current.on('closed', () => { if (win === current) win = null; });
  current.loadURL(server).catch(() => {}); // Fehler behandelt did-fail-load
}

function openSetup(message = '') {
  if (setup) {
    setup.focus();
    return;
  }
  setup = new BrowserWindow({
    width: 520, height: 480, resizable: false, icon: ICON, title: 'Verbindung', autoHideMenuBar: true,
    webPreferences: { ...safePrefs(), preload: path.join(__dirname, 'preload.js') },
  });
  setup.webContents.on('will-navigate', (e) => e.preventDefault());
  setup.webContents.setWindowOpenHandler(() => ({ action: 'deny' }));
  setup.on('closed', () => { setup = null; });
  setup.loadFile(SETUP, { query: { url: server || '', message } });
}

ipcMain.handle('connect', async (event, input) => {
  if (!event.senderFrame || !event.senderFrame.url.startsWith(pathToFileURL(SETUP).href)) return 'Nicht erlaubt.';
  const url = normalizeUrl(input);
  if (!url) return 'Bitte eine gültige Adresse eingeben. Sie muss mit https:// beginnen.';
  try {
    const res = await net.fetch(new URL('manifest.webmanifest', url).href, { signal: AbortSignal.timeout(15000), cache: 'no-store' });
    if (!res.ok || (await res.json()).name !== 'Werkstatt-Infosystem') throw new Error('anderer Dienst');
  } catch {
    return 'Unter dieser Adresse wurde kein Werkstatt-Infosystem gefunden.';
  }
  fs.writeFileSync(configFile(), JSON.stringify({ url }));
  server = url;
  openMain();
  setup?.close();
  return null;
});

function buildMenu() {
  Menu.setApplicationMenu(Menu.buildFromTemplate([
    { label: 'Datei', submenu: [
      { label: 'Startseite', accelerator: 'Alt+Home', click: () => win?.loadURL(server).catch(() => {}) },
      { label: 'Drucken …', accelerator: 'Ctrl+P', click: () => BrowserWindow.getFocusedWindow()?.webContents.print() },
      { type: 'separator' },
      { label: 'Server ändern …', click: () => openSetup() },
      { type: 'separator' },
      { role: 'quit', label: 'Beenden' },
    ] },
    { label: 'Bearbeiten', submenu: [
      { role: 'undo', label: 'Rückgängig' }, { role: 'redo', label: 'Wiederholen' }, { type: 'separator' },
      { role: 'cut', label: 'Ausschneiden' }, { role: 'copy', label: 'Kopieren' }, { role: 'paste', label: 'Einfügen' }, { role: 'selectAll', label: 'Alles auswählen' },
    ] },
    { label: 'Ansicht', submenu: [
      { role: 'reload', label: 'Neu laden' }, { type: 'separator' },
      { role: 'zoomIn', label: 'Vergrößern', accelerator: 'Ctrl+=' }, { role: 'zoomOut', label: 'Verkleinern' }, { role: 'resetZoom', label: 'Normale Größe' }, { type: 'separator' },
      { role: 'togglefullscreen', label: 'Vollbild' },
    ] },
  ]));
}

if (!app.requestSingleInstanceLock()) {
  app.quit();
} else {
  app.on('second-instance', () => {
    const w = win || setup;
    if (w) {
      if (w.isMinimized()) w.restore();
      w.focus();
    }
  });
  app.whenReady().then(() => {
    // Kamera, Mikrofon, Standort usw. werden nie benötigt.
    session.defaultSession.setPermissionRequestHandler((_c, _p, done) => done(false));
    session.defaultSession.setPermissionCheckHandler(() => false);
    buildMenu();
    server = readServer();
    if (server) openMain(); else openSetup();
  });
  app.on('window-all-closed', () => app.quit());
}
