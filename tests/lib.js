'use strict';
const crypto = require('crypto');

/** Virtueller Passkey-Speicher im Browser, wie Windows Hello oder Face ID. */
async function authenticator(page) {
  const cdp = await page.context().newCDPSession(page);
  await cdp.send('WebAuthn.enable');
  const { authenticatorId } = await cdp.send('WebAuthn.addVirtualAuthenticator', { options: { protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true, isUserVerified: true, automaticPresenceSimulation: true } });
  return { cdp, authenticatorId };
}

/** Richtet auf der Seite „Konto absichern“ einen Passkey ein und gibt die Notfallcodes zurück. */
async function enroll(page) {
  const auth = await authenticator(page);
  await page.waitForSelector('text=Konto absichern');
  await page.click('button:text("Passkey einrichten")');
  await page.waitForSelector('text=Ihre Notfallcodes');
  const codes = await page.locator('.codes li').allInnerTexts();
  await page.click('text=Ich habe die Codes gesichert');
  await page.waitForSelector('text=Guten Tag');
  return { ...auth, codes };
}

/** Code einer Authenticator-App. offset verschiebt um ganze Zeitschritte. */
function totp(secret, offset = 0) {
  const bits = [...secret.replace(/\s/g, '')].map((c) => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'.indexOf(c).toString(2).padStart(5, '0')).join('');
  const key = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)));
  const msg = Buffer.alloc(8); msg.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000) + offset));
  const h = crypto.createHmac('sha1', key).update(msg).digest();
  return String((h.readUInt32BE(h[19] & 15) & 0x7fffffff) % 1e6).padStart(6, '0');
}
module.exports = { authenticator, enroll, totp };
