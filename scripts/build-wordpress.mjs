import { cp, mkdir, readFile, readdir, stat, writeFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { dirname, join, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const dist = join(root, 'dist');
const output = join(root, 'wordpress-build');
const theme = join(output, 'ui-kit');
const archive = join(output, 'ui-kit-wordpress.zip');
const html = await readFile(join(dist, 'index.html'), 'utf8');
const head = html.match(/<head>([\s\S]*?)<\/head>/i)?.[1];
const body = html.match(/<body[^>]*>([\s\S]*?)<\/body>/i)?.[1];
if (!head || !body) throw new Error('В dist/index.html не найдены head и body.');
const title = head.match(/<title\b[^>]*>([\s\S]*?)<\/title>/i)?.[1].trim();
if (!title) throw new Error('В dist/index.html не найден непустой title.');
const descriptionTag = [...head.matchAll(/<meta\b[^>]*>/gi)]
  .map(match => match[0]).find(tag => /\bname=["']description["']/i.test(tag));
const description = descriptionTag?.match(/\bcontent=(["'])([\s\S]*?)\1/i)?.[2].trim();
if (!description) throw new Error('В dist/index.html не найден непустой description.');
const main = body.match(/<main\b[\s\S]*?<\/main>/i);
if (!main) throw new Error('В dist/index.html не найден main.');

const phpString = (value) => "'" + value.replaceAll('\\', '\\\\').replaceAll("'", "\\'") + "'";
const assetExpression = (path) => `<?php echo esc_url( get_theme_file_uri( ${phpString('/assets/' + path)} ) ); ?>`;
const homeExpression = (path = '/') => `<?php echo esc_url( home_url( ${phpString(path)} ) ); ?>`;
const localAsset = (url) => url.startsWith('./') || /^\/(?:img|assets|css|js)\//.test(url);
const assetPath = (url) => url.replace(/^(?:\.\/|\/)/, '');

function rewriteAssets(markup) {
  return markup.replace(/\b(src|href|poster|content)=(['"])(.*?)\2/g, (match, attr, quote, url) => {
    if (localAsset(url)) return `${attr}=${quote}${assetExpression(assetPath(url))}${quote}`;
    if (url.startsWith('https://ui-kit.ru/')) {
      const path = url.slice('https://ui-kit.ru/'.length);
      const expression = path === 'social-preview.jpg' || path === 'apple-touch-icon.png'
        ? assetExpression(path) : homeExpression('/' + path);
      return `${attr}=${quote}${expression}${quote}`;
    }
    if (attr === 'href' && (url === '/' || /^#[a-z]/i.test(url))) {
      return `${attr}=${quote}${homeExpression(url === '/' ? '/' : '/' + url)}${quote}`;
    }
    return match;
  });
}

const styles = [...head.matchAll(/<link\b[^>]*rel="stylesheet"[^>]*href="([^"]+)"[^>]*>/gi)];
const scripts = [...html.matchAll(/<script\b[^>]*src="([^"]+)"[^>]*><\/script>/gi)];
if (!styles.length || !scripts.length) throw new Error('В сборке не найдены CSS или JavaScript.');

const assets = {};
for (const [kind, matches] of [['styles', styles], ['scripts', scripts]]) {
  assets[kind] = [];
  for (const match of matches) {
    const path = assetPath(match[1]);
    const fullPath = resolve(dist, path);
    if (!fullPath.startsWith(dist + sep)) throw new Error(`Некорректный путь ресурса: ${path}`);
    const bytes = await readFile(fullPath);
    const version = createHash('sha256').update(bytes).digest('hex').slice(0, 12);
    assets[kind].push(`array( 'path' => ${phpString('assets/' + path)}, 'version' => '${version}' )`);
  }
}

// Копируем только готовые ресурсы; исходники, зависимости и настройки сервера в тему не попадают.
await mkdir(theme, { recursive: true });
await cp(join(root, 'wordpress', 'theme'), theme, { recursive: true });
await writeFile(join(theme, 'landing-title.php'), `<?php\nreturn ${phpString(title)};\n`);
await writeFile(join(theme, 'landing-description.php'), `<?php\nreturn ${phpString(description)};\n`);
await mkdir(join(theme, 'assets'), { recursive: true });
for (const entry of await readdir(dist, { withFileTypes: true })) {
  if (['index.html', 'robots.txt', 'sitemap.xml'].includes(entry.name)) continue;
  await cp(join(dist, entry.name), join(theme, 'assets', entry.name), { recursive: true });
}
await writeFile(join(theme, 'assets.php'), `<?php\nreturn array(\n  'styles' => array( ${assets.styles.join(', ')} ),\n  'scripts' => array( ${assets.scripts.join(', ')} )\n);\n`);

let commonHead = head
  .replace(/<title>[\s\S]*?<\/title>/gi, '')
  .replace(/<meta\b[^>]*name="robots"[^>]*>/gi, '')
  .replace(/<meta\b[^>]*charset[^>]*>/gi, '<meta charset="<?php bloginfo( \'charset\' ); ?>" />')
  .replace(/<script\b[^>]*src="[^"]+"[^>]*><\/script>/gi, '')
  .replace(/<link\b[^>]*rel="(?:stylesheet|modulepreload)"[^>]*>/gi, '');
const schemaTag = commonHead.match(/<script\b[^>]*type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/i);
if (!schemaTag) throw new Error('Не найдена структурированная разметка сайта.');
const schema = JSON.parse(schemaTag[1]);
await writeFile(join(theme, 'schema.json'), JSON.stringify(schema, null, 2) + '\n');
commonHead = commonHead.replace(schemaTag[0], '');
const metadata = [];
commonHead = commonHead.replace(/<meta\b[^>]*(?:name="description"|property="og:[^"]+")[^>]*>|<link\b[^>]*rel="canonical"[^>]*>/gi, (tag) => {
  metadata.push(tag);
  return '';
});
await writeFile(join(theme, 'metadata.php'), rewriteAssets(metadata.join('\n')) + '\n<script type="application/ld+json"><?php uikit_landing_schema(); ?></script>\n');

const headerMarkup = body.slice(0, main.index);
const footerMarkup = body.slice(main.index + main[0].length)
  .replace(/<script\b[^>]*src="[^"]+"[^>]*><\/script>/gi, '');
const header = `<!doctype html>
<html <?php language_attributes(); ?>>
<head>
${rewriteAssets(commonHead).trim()}
<?php if ( uikit_landing_has_metadata() ) { get_template_part( 'metadata' ); } ?>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
${rewriteAssets(headerMarkup).trim()}
`;
const footer = `${rewriteAssets(footerMarkup).trim()}
<?php wp_footer(); ?>
</body>
</html>
`;
await writeFile(join(theme, 'header.php'), header);
await writeFile(join(theme, 'front-page.php'), `<?php get_header(); ?>\n${rewriteAssets(main[0])}\n<?php get_footer(); ?>\n`);
await writeFile(join(theme, 'footer.php'), footer);

// Убеждаемся, что все локальные ссылки из HTML ведут в ресурсы темы.
for (const match of html.matchAll(/\b(?:src|href|poster|content)=(['"])(.*?)\1/g)) {
  if (!localAsset(match[2])) continue;
  const path = assetPath(match[2]).split(/[?#]/)[0];
  await stat(join(theme, 'assets', path));
}

// Проверяем и ресурсы внутри CSS: фоновые картинки и все начертания шрифтов.
for (const style of styles) {
  const stylesheet = join(theme, 'assets', assetPath(style[1]));
  const css = await readFile(stylesheet, 'utf8');
  for (const match of css.matchAll(/url\(\s*(?:"([^"]*)"|'([^']*)'|([^)]*?))\s*\)/g)) {
    const url = (match[1] ?? match[2] ?? match[3]).trim();
    if (/^(?:data:|https?:|\/\/|#)/i.test(url)) continue;
    if (url.startsWith('/')) throw new Error(`CSS содержит путь от корня сайта: ${url}`);
    const path = decodeURIComponent(url.split(/[?#]/)[0]);
    await stat(resolve(dirname(stylesheet), path));
  }
}

// Отдельные файлы для обновления формы в установленной теме без замены functions.php.
const formUpdate = join(output, 'form-update');
await mkdir(join(formUpdate, 'inc'), { recursive: true });
await cp(join(theme, 'inc', 'request-form.php'), join(formUpdate, 'inc', 'request-form.php'));
await cp(join(theme, 'assets.php'), join(formUpdate, 'assets.php'));
for (const match of [...styles, ...scripts]) {
  const path = join('assets', assetPath(match[1]));
  await mkdir(dirname(join(formUpdate, path)), { recursive: true });
  await cp(join(theme, path), join(formUpdate, path));
}
await cp(join(root, 'wordpress', 'FORM-UPDATE.md'), join(formUpdate, 'FORM-UPDATE.md'));

execFileSync('powershell.exe', [
  '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass',
  '-File', join(root, 'scripts', 'package-wordpress.ps1'),
  '-ThemePath', theme, '-ArchivePath', archive,
], { stdio: 'inherit' });
console.log(`Тема WordPress: ${relative(root, archive)}`);
