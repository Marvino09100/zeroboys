'use strict';

/** Prüft die Serveradresse und ergänzt https://. Unverschlüsselt ist nur der eigene Rechner erlaubt. */
function normalizeUrl(input) {
  let text = String(input ?? '').trim();
  if (!text) return null;
  if (!/^[a-z][a-z0-9+.-]*:\/\//i.test(text)) text = 'https://' + text;
  let url;
  try {
    url = new URL(text);
  } catch {
    return null;
  }
  const local = ['localhost', '127.0.0.1'].includes(url.hostname);
  if (url.protocol !== 'https:' && !(url.protocol === 'http:' && local)) return null;
  if (url.username || url.password) return null;
  return url.origin + url.pathname.replace(/[^/]*$/, '');
}

/** Liegt die Adresse auf dem eingestellten Server? */
function isInside(target, server) {
  try {
    return Boolean(server) && new URL(target).origin === new URL(server).origin;
  } catch {
    return false;
  }
}

module.exports = { normalizeUrl, isInside };
