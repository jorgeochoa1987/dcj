import { chromium } from 'playwright';
import { createServer } from 'http';
import { readFile } from 'fs/promises';
import { join, extname } from 'path';
import { fileURLToPath } from 'url';
import { dirname } from 'path';

const __dirname = dirname(fileURLToPath(import.meta.url));
const theme = join(__dirname, '..', 'wp-content/themes/devconjorge');
const outDir = join(theme, 'assets/img/juegos');

const MIME = {
  '.html': 'text/html',
  '.js': 'application/javascript',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.webp': 'image/webp',
};

function startServer(root) {
  return new Promise((resolve) => {
    const server = createServer(async (req, res) => {
      let path = req.url?.split('?')[0] || '/';
      if (path === '/') path = '/zombia/index.html';
      const filePath = join(root, path.replace(/^\//, ''));
      try {
        const data = await readFile(filePath);
        const ext = extname(filePath);
        res.writeHead(200, { 'Content-Type': MIME[ext] || 'application/octet-stream' });
        res.end(data);
      } catch {
        res.writeHead(404);
        res.end();
      }
    });
    server.listen(0, '127.0.0.1', () => {
      const port = server.address().port;
      resolve({ server, base: `http://127.0.0.1:${port}` });
    });
  });
}

async function captureZombia(base, page) {
  await page.setViewportSize({ width: 1280, height: 720 });
  await page.goto(`${base}/zombia/index.html`, { waitUntil: 'networkidle', timeout: 120000 });
  await page.waitForTimeout(2000);
  const play = page.locator('#startBtn');
  if (await play.isVisible().catch(() => false)) {
    await play.click();
    await page.waitForTimeout(1500);
  }
  const select = page.locator('#select');
  if (await select.isVisible().catch(() => false)) {
    await page.locator('.card').first().click();
    await page.waitForTimeout(2500);
  }
  await page.screenshot({ path: join(outDir, 'zombia.jpg'), type: 'jpeg', quality: 85 });
}

async function captureDesvelo(base, page) {
  await page.setViewportSize({ width: 405, height: 720 });
  await page.goto(`${base}/desvelo/index.html`, { waitUntil: 'networkidle', timeout: 120000 });
  await page.waitForTimeout(4000);
  await page.screenshot({ path: join(outDir, 'desvelo.jpg'), type: 'jpeg', quality: 85 });
}

(async () => {
  const { mkdir } = await import('fs/promises');
  await mkdir(outDir, { recursive: true });
  const { server, base } = await startServer(theme);
  const browser = await chromium.launch();
  try {
    const page = await browser.newPage();
    await captureZombia(base, page);
    await captureDesvelo(base, page);
    console.log('OK', outDir);
  } finally {
    await browser.close();
    server.close();
  }
})();