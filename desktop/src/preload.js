'use strict';
const { contextBridge, ipcRenderer } = require('electron');
contextBridge.exposeInMainWorld('wis', { connect: (url) => ipcRenderer.invoke('connect', String(url)) });
