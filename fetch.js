// fetch.js - V2 - FIX Download is starting
const { chromium } = require('playwright');
const fs = require('fs');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({
    acceptDownloads: true,
    userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
  });
  const page = await context.newPage();

  // Kalau tvplay malah download, tangkep download-nya jadi raw.m3u
  page.on('download', async (download) => {
    console.log('Ke-detect download, lagi nyimpen jadi raw.m3u...');
    const path = await download.path();
    if (path) {
      fs.copyFileSync(path, 'raw.m3u');
      console.log('BERHASIL simpan dari download, panjang:', fs.statSync('raw.m3u').size);
    }
  });

  try {
    console.log('Langsung tembak getplaylist.php, gak usah buka homepage...');
    // Langsung ke targetnya, jangan ke tvplay.my.id/ lagi
    // Pake waitUntil commit biar gak nunggu download kelar
    await page.goto('https://tvplay.my.id/file/startplay/madplaylist/getplaylist.php', {
      waitUntil: 'commit',
      timeout: 60000
    }).catch(e => console.log('goto ke-potong download (ini normal):', e.message));

    await page.waitForTimeout(8000);

    // Kalau gak ke-download otomatis, coba ambil lewat fetch di dalem browser
    if (!fs.existsSync('raw.m3u') || fs.statSync('raw.m3u').size < 100) {
      console.log('Coba ambil lewat fetch di browser...');
      const res = await page.evaluate(async () => {
        try {
          const r = await fetch('https://tvplay.my.id/file/startplay/madplaylist/getplaylist.php', {
            headers: { 'Referer': 'https://tvplay.my.id/' }
          });
          return { status: r.status, text: await r.text() };
        } catch (e) { return { status: 0, text: 'ERROR: ' + e.message }; }
      });
      console.log('Status fetch:', res.status, '| Panjang:', res.text.length);
      console.log('Awal isi:', res.text.slice(0, 200));
      if (res.status === 200 && res.text.includes('#EXTM3U')) {
        fs.writeFileSync('raw.m3u', res.text);
        console.log('BERHASIL simpan dari fetch');
      }
    }

    if (fs.existsSync('raw.m3u')) {
      console.log('File raw.m3u ada, ukuran:', fs.statSync('raw.m3u').size);
      console.log('Isi awal raw.m3u:', fs.readFileSync('raw.m3u', 'utf8').slice(0, 300));
    } else {
      console.log('GAGAL - raw.m3u gak kebikin');
      if (!fs.existsSync('raw.m3u')) fs.writeFileSync('raw.m3u', '#EXTM3U\n');
    }

  } catch (e) {
    console.log('ERROR fetch.js:', e.message);
    if (!fs.existsSync('raw.m3u')) fs.writeFileSync('raw.m3u', '#EXTM3U\n');
  }
  await browser.close();
})();
