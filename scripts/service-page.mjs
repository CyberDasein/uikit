import { copyFile, mkdir, readFile, readdir, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const dir = join(root, 'new-page');
export const serviceSlug = 'landing-pod-klyuch';
export const menuPattern = /(<nav\b[^>]*(?:id="header-nav"|class="footer__nav")[^>]*>)([\s\S]*?)(<\/nav>)/g;
const requestSlots = {
  title: '<h2 class="request__title">Заявка на лендинг</h2>',
  heading: `<h3 id="request-form" class="request__step"><span aria-hidden="true">02</span>Как с вами связаться</h3>
          <p class="request__text">Выберите удобный способ связи. В комментарии можно рассказать об услуге и указать желаемую дату запуска.</p>`,
  context: `<input type="hidden" name="request_type" value="landing">
            <p class="request__materials" hidden>Материалы в заявке — <span></span>. <a href="#prepare">Изменить список</a></p>`,
};
const introPattern = /<!-- request:intro -->([\s\S]*?)<!-- \/request:intro -->/;
const sitePattern = /<!-- request:site -->([\s\S]*?)<!-- \/request:site -->/;

export function requestSection(html) {
  const section = html.match(/<section id="request"[\s\S]*?<\/section>/)?.[0];
  if (!section || !introPattern.test(section) || !sitePattern.test(section) ||
      Object.keys(requestSlots).some(key => !section.includes(`<!-- request:${key} -->`))) {
    throw new Error('В общей форме не найдены места для описания и параметров заявки.');
  }
  return section;
}

export function serviceRequest(home, intro, shared = false) {
  const slot = (landing, audit = '') => shared
    ? `<?php if ( ! empty( $args['landing'] ) ) : ?>${landing}${audit ? `<?php else : ?>${audit}` : ''}<?php endif; ?>`
    : landing;
  return requestSection(home)
    .replace(introPattern, (_, audit) => slot(intro.trim(), audit))
    .replace(sitePattern, (_, field) => shared ? `<?php if ( empty( $args['landing'] ) ) : ?>${field}<?php endif; ?>` : '')
    .replace(/(<textarea\b[^>]*placeholder=")([^"]+)"/, (_, start, audit) =>
      start + slot('Подробно опишите задачу и укажите желаемую дату запуска', audit) + '"')
    .replace(/<!-- request:(title|heading|context) -->/g, (_, key) => slot(requestSlots[key]));
}

// В статике и в режиме разработки используем те же шапку, форму и подвал, что и на главной.
async function render(home) {
  const [main, intro, menu] = await Promise.all(['service.html', 'request-intro.html', 'navigation.html'].map(
    name => readFile(join(dir, name), 'utf8')
  ));
  const request = serviceRequest(home, intro);
  return home
    .replace(/<title>[\s\S]*?<\/title>/, '<title>Создание лендинга под ключ за 15 999 ₽ | UI-KIT</title>')
    .replace(/<meta name="description"[\s\S]*?>/, '<meta name="description" content="Создадим лендинг под ключ за 5 рабочих дней. В цену 15 999 ₽ входят структура, тексты, дизайн, мобильная версия, форма заявок и запуск на вашем домене.">')
    .replace(/<meta property="og:[^>]*>|<link rel="canonical"[^>]*>|<script type="application\/ld\+json">[\s\S]*?<\/script>/g, '')
    .replace(menuPattern, (_, open, links, close) => open + menu + close)
    .replaceAll('href="/#', 'href="../index.html#')
    .replaceAll(/(src|href)="\.\//g, '$1="../')
    .replace(/<main\b[\s\S]*?<\/main>/, () => main.replace('<!-- site:request -->', () => request))
    .replaceAll('href="/"', 'href="../index.html"');
}

async function serviceFiles() {
  const files = new Map();
  for (const name of await readdir(join(dir, 'assets'))) {
    if (name.endsWith('.webp')) files.set(name, join(dir, 'assets', name));
  }
  for (const icon of ['Search-icon.svg', 'Image-icon.svg', 'lucide_rocket.svg']) {
    files.set(icon, join(root, 'src/img', icon));
  }
  return files;
}

export function servicePage() {
  const route = `/${serviceSlug}/`;
  return {
    name: 'ui-kit-service-page',
    async configureServer(server) {
      const files = await serviceFiles();
      server.watcher.add([join(dir, 'service.html'), join(dir, 'request-intro.html'), join(dir, 'navigation.html')]);
      server.middlewares.use(async (req, res, next) => {
        const path = req.url.split('?')[0];
        if (!path.startsWith(route)) return next();
        try {
          if (path === route || path === route + 'index.html') {
            const home = await readFile(join(root, 'src/index.html'), 'utf8');
            res.setHeader('Content-Type', 'text/html; charset=utf-8');
            res.end(await server.transformIndexHtml(path, await render(home)));
          } else {
            const file = files.get(path.slice((route + 'assets/').length));
            if (!path.startsWith(route + 'assets/') || !file) return next();
            res.setHeader('Content-Type', file.endsWith('.svg') ? 'image/svg+xml' : 'image/webp');
            res.end(await readFile(file));
          }
        } catch (error) {
          next(error);
        }
      });
    },
    async writeBundle({ dir: dist }) {
      const target = resolve(dist, serviceSlug);
      await mkdir(join(target, 'assets'), { recursive: true });
      // Единственный JS-бандл работает и при открытии предпросмотра через file://.
      const html = (await render(await readFile(join(dist, 'index.html'), 'utf8')))
        .replace('<script type="module" crossorigin src=', '<script defer src=')
        .replace('<link rel="stylesheet" crossorigin href=', '<link rel="stylesheet" href=');
      await writeFile(join(target, 'index.html'), html);
      for (const [file, source] of await serviceFiles()) {
        await copyFile(source, join(target, 'assets', file));
      }
    },
  };
}
