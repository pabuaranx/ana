// fetch.js - ambil getplaylist.php pake Chromium asli, bukan curl
const { chromium } = require('playwright');
const fs = require('fs');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage({
    userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
  });
  try {
    console.log('Buka halaman depan dulu biar dapet cookie...');
    await page.goto('https://tvplay.my.id/', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(5000);

    console.log('Tembak getplaylist.php...');
    const res = await page.evaluate(async () => {
      const r = await fetch('https://tvplay.my.id/file/startplay/madplaylist/getplaylist.php', {
        headers: { 'Referer': 'https://tvplay.my.id/' }
      });
      return { status: r.status, text: await r.text() };
    });

    console.log('Status:', res.status, '| Panjang:', res.text.length);
    console.log('Awal isi:', res.text.slice(0, 200));

    if (res.status === 200 && res.text.includes('#EXTM3U')) {
      fs.writeFileSync('raw.m3u', res.text);
      console.log('BERHASIL simpan raw.m3u');
    } else {
      console.log('GAGAL - masih 403 / bukan M3U, file lama dipertahankan');
      // Jangan bikin file baru kalau gagal, biar eve-github.php pake raw.m3u lama
      if (!fs.existsSync('raw.m3u')) fs.writeFileSync('raw.m3u', '#EXTM3U\n');
    }
  } catch (e) {
    console.log('ERROR fetch.js:', e.message);
    if (!fs.existsSync('raw.m3u')) fs.writeFileSync('raw.m3u', '#EXTM3U\n');
  }
  await browser.close();
})();
