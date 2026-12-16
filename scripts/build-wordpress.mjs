import { cp, mkdir, readFile, readdir, stat, writeFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { dirname, join, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';
import { compile } from 'sass';
import { menuPattern, requestSection, serviceRequest, serviceSlug } from './service-page.mjs';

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

function rewriteAssets(markup, service = false, target = 'theme') {
  const links = markup.replace(/<a [^>]*data-service-link[^>]*>[^<]*<\/a>/g, '<?php uikit_service_page_link(); ?>');
  return links.replace(/\b(src|srcset|href|poster|content)=(['"])(.*?)\2/g, (match, attr, quote, url) => {
    if (url === 'https://ui-kit.ru/политика-конфиденциальности/') {
      return `href="<?php echo esc_url( get_privacy_policy_url() ?: home_url( '/политика-конфиденциальности/' ) ); ?>"`;
    }
    if (service && url.startsWith('#')) return match;
    if (url === '#request') {
      return `href="<?php echo uikit_is_service_page() ? '#request' : esc_url( home_url( '/#request' ) ); ?>"`;
    }
    if (service && url.startsWith('./assets/')) {
      if (target === 'plugin') {
        return `${attr}=${quote}<?php echo esc_url( plugins_url( ${phpString(url.slice(2))}, __FILE__ ) ); ?>${quote}`;
      }
      if (target === 'theme-update') {
        return `${attr}=${quote}<?php echo esc_url( get_theme_file_uri( ${phpString('/' + serviceSlug + '/' + url.slice(2))} ) ); ?>${quote}`;
      }
      return `${attr}=${quote}${assetExpression(serviceSlug + '/' + url.slice('./assets/'.length))}${quote}`;
    }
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

const intro = await readFile(join(root, 'new-page/request-intro.html'), 'utf8');
const service = await readFile(join(root, 'new-page/service.html'), 'utf8');
const navigation = join(root, 'new-page/navigation.html');
const serviceWithForm = service.replace('<!-- site:request -->', () => serviceRequest(html, intro));
const serviceCSS = compile(join(root, 'src/scss/layout/_service-page.scss'), { style: 'compressed' });

async function buildAddon(addon, target) {
  await mkdir(join(addon, 'inc'), { recursive: true });
  await cp(navigation, join(addon, 'inc/navigation.html'));
  for (const file of ['service-page.php', 'service-seo.php', 'request-handler.php']) {
    await cp(join(root, 'wordpress/theme/inc', file), join(addon, 'inc', file));
  }
  await cp(join(root, 'wordpress/service-update/setup.php'), join(addon, 'inc/setup.php'));
  await cp(join(dist, serviceSlug, 'assets'), join(addon, 'assets'), { recursive: true });
  const addonMain = rewriteAssets(serviceWithForm, true, target);
  if (/\b(?:name="site"|id="req-site")/.test(addonMain)) throw new Error('В форму лендинга попало поле адреса сайта.');
  await writeFile(join(addon, 'landing.php'), `<?php defined( 'ABSPATH' ) || exit; get_header(); ?>\n${addonMain}\n<?php get_footer(); ?>\n`);
  await cp(join(dist, 'js/index.js'), join(addon, 'assets/index.js'));
  await writeFile(join(addon, 'assets/service.css'), serviceCSS.css);
  await cp(join(root, 'wordpress/service-update/menu.css'), join(addon, 'assets/menu.css'));
  for (const match of serviceWithForm.matchAll(/\b(?:src|srcset|href)="\.\/assets\/([^"?]+)[^"]*"/g)) {
    await stat(join(addon, 'assets', match[1]));
  }
}

function packageWordPress(directory, zip, ...options) {
  execFileSync('powershell.exe', [
    '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass',
    '-File', join(root, 'scripts', 'package-wordpress.ps1'),
    '-ThemePath', directory, '-ArchivePath', zip, ...options,
  ], { stdio: 'inherit' });
}

// Один новый каталог внутри установленной темы. Файлы самой темы в ZIP не входят.
if (!process.argv.includes('--service-only')) {
  const update = join(output, 'theme-update');
  const folder = join(update, serviceSlug);
  const zip = join(update, serviceSlug + '.zip');
  await buildAddon(folder, 'theme-update');
  await cp(join(root, 'wordpress/theme-update/load.php'), join(folder, 'load.php'));
  await cp(join(root, 'wordpress/theme-update/README.md'), join(update, 'README.md'));
  packageWordPress(folder, zip, '-ThemeUpdate');
  console.log(`Дополнение для темы UI-KIT: ${relative(root, zip)}`);
  if (process.argv.includes('--theme-update')) process.exit(0);
}

// Отдельный вариант установки через wp-content/mu-plugins.
const mu = join(output, 'service-update', 'wp-content', 'mu-plugins');
const addon = join(mu, 'ui-kit-service');
await buildAddon(addon, 'plugin');
await cp(join(root, 'wordpress/service-update/ui-kit-service.php'), join(mu, 'ui-kit-service.php'));
await cp(join(root, 'wordpress/SERVICE-UPDATE.md'), join(output, 'service-update/README.md'));
console.log('Готово дополнение для установленной темы в wordpress-build/service-update');

if (process.argv.includes('--service-only')) process.exit(0);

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
await cp(navigation, join(theme, 'inc/navigation.html'));
await writeFile(join(theme, 'landing-title.php'), `<?php\nreturn ${phpString(title)};\n`);
await writeFile(join(theme, 'landing-description.php'), `<?php\nreturn ${phpString(description)};\n`);
await mkdir(join(theme, 'assets'), { recursive: true });
for (const entry of await readdir(dist, { withFileTypes: true })) {
  if (['index.html', 'robots.txt', 'sitemap.xml', serviceSlug].includes(entry.name)) continue;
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

function sharedNavigation(markup) {
  return markup.replace(menuPattern, (_, open, links, close) =>
    `${open}<?php if ( uikit_is_service_page() ) : echo uikit_service_navigation(); else : ?>${links}<?php endif; ?>${close}`
  );
}
const headerMarkup = sharedNavigation(body.slice(0, main.index));
const footerMarkup = sharedNavigation(body.slice(main.index + main[0].length))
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
const form = requestSection(main[0]);

const requestTemplate = serviceRequest(html, intro, true);
await writeFile(join(theme, 'request.php'), rewriteAssets(requestTemplate, true));
const homeMain = rewriteAssets(main[0].replace(form, "<?php get_template_part( 'request' ); ?>"));
const serviceMain = rewriteAssets(service, true).replace('<!-- site:request -->',
  "<?php get_template_part( 'request', null, array( 'landing' => true ) ); ?>");
await cp(join(dist, serviceSlug, 'assets'), join(theme, 'assets', serviceSlug), { recursive: true });
for (const [file, content] of [['front-page.php', homeMain], ['landing.php', serviceMain]]) {
  await writeFile(join(theme, file), `<?php get_header(); ?>\n${content}\n<?php get_footer(); ?>\n`);
}
await writeFile(join(theme, 'footer.php'), footer);

// Убеждаемся, что все локальные ссылки из HTML ведут в ресурсы темы.

for (const match of html.matchAll(/\b(?:src|href|poster|content)=(['"])(.*?)\1/g)) {
  if (match[2] === `./${serviceSlug}/index.html`) continue;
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
await cp(join(theme, 'inc', 'request-handler.php'), join(formUpdate, 'inc', 'request-handler.php'));
await cp(join(theme, 'assets.php'), join(formUpdate, 'assets.php'));
for (const match of [...styles, ...scripts]) {
  const path = join('assets', assetPath(match[1]));
  await mkdir(dirname(join(formUpdate, path)), { recursive: true });
  await cp(join(theme, path), join(formUpdate, path));
}
await cp(join(root, 'wordpress', 'FORM-UPDATE.md'), join(formUpdate, 'FORM-UPDATE.md'));

packageWordPress(theme, archive);
console.log(`Тема WordPress: ${relative(root, archive)}`);
