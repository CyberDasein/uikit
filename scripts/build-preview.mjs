import { readFileSync, writeFileSync } from 'node:fs';
import { extname } from 'node:path';
import { serviceSlug } from './service-page.mjs';

const dist = new URL('../dist/', import.meta.url);
const types = {
  '.webp': 'image/webp', '.svg': 'image/svg+xml', '.png': 'image/png',
  '.jpg': 'image/jpeg', '.ttf': 'font/ttf',
};

function embed(path, base) {
  const file = new URL(path, base);
  file.search = '';
  const type = types[extname(file.pathname)];
  if (!type || !file.href.startsWith(dist.href)) throw new Error(`Неизвестный ресурс: ${path}`);
  return `data:${type};base64,${readFileSync(file, 'base64')}`;
}

function page(path) {
  const file = new URL(path, dist);
  const html = readFileSync(file, 'utf8');
  const title = html.match(/<title>(.*?)<\/title>/)[1];
  const body = html.match(/<body>([\s\S]*?)<\/body>/)[1]
    .replaceAll(`href="./${serviceSlug}/index.html"`, `href="./${serviceSlug}.html"`)
    .replaceAll('href="/"', 'href="./index.html"')
    .replaceAll('href="../index.html', 'href="./index.html')
    .replace(/\b(src|srcset|href)="(\.\.?\/(?:img|assets)\/[^"]+)"/g,
      (_, attr, url) => `${attr}="${embed(url, file)}"`);
  return { title, body };
}

const stylesheet = new URL('css/index.css', dist);
const css = readFileSync(stylesheet, 'utf8').replace(/url\(["']?(\.\.?\/[^)"']+)["']?\)/g,
  (_, path) => `url("${embed(path, stylesheet)}")`);
const js = readFileSync(new URL('js/index.js', dist), 'utf8').replaceAll('</script', '<\\/script');

function savePage(source, output) {
  const { title, body } = page(source);
  const preview = `<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>${title}</title>
  <link rel="icon" href="${embed('favicon.svg', dist)}">
  <style>${css}</style>
  <script type="module">${js}</script>
</head>
<body>
  ${body}
</body>
</html>`;
  writeFileSync(new URL(`../${output}`, import.meta.url), preview);
  console.log(`Готов ${output} в корне проекта.`);
}

savePage('index.html', 'index.html');
savePage(`${serviceSlug}/index.html`, `${serviceSlug}.html`);
