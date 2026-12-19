#!/usr/bin/env node
/**
 * Экспорт контента сайта в формат WordPress (WXR) + сборка пакета для Jino.
 *
 *   npm run export                  → dist/content.xml, dist/theme.zip, dist/mu-plugins.zip
 *   SITE_URL=https://stand.iaglobus.ru npm run export
 */
import { mkdir, readFile, writeFile, cp, rm, mkdtemp } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const THEME = path.join(ROOT, 'wordpress/wp-content/themes/ambulatoria-med');
const MU = path.join(ROOT, 'wordpress/wp-content/mu-plugins');
const DIST = path.join(ROOT, 'dist');

const BASE = (process.env.SITE_URL || 'https://stand.iaglobus.ru').replace(/\/+$/, '');
const SITE_TITLE = 'Амбулатория здоровья';
const AUTHOR = 'ambadmin';

const xml = (value = '') =>
	String(value)
		.replace(/&/g, '&amp;')
		.replace(/</g, '&lt;')
		.replace(/>/g, '&gt;')
		.replace(/"/g, '&quot;');

const cdata = (value = '') => `<![CDATA[${String(value).replace(/]]>/g, ']]]]><![CDATA[>')}]]>`;

const digits = (phone) => phone.replace(/[^\d+]/g, '');

function tokens(settings) {
	return {
		'{{THEME_URI}}': `${BASE}/wp-content/themes/ambulatoria-med`,
		'{{HOME}}': `${BASE}/`,
		'{{PHONE}}': settings.phone_main || '+7 (3812) 50-30-03',
		'{{PHONE_HREF}}': `tel:${digits(settings.phone_main || '+73812503003')}`,
		'{{PHONE2}}': settings.phone_second || '+7 (904) 327-30-03',
		'{{PHONE2_HREF}}': `tel:${digits(settings.phone_second || '+79043273003')}`,
		'{{ADDRESS}}': settings.address || 'г. Омск, ул. Взлётная, 3',
		'{{EMAIL}}': settings.email || 'info@ambulatoriamed.ru',
		'{{HOURS}}': settings.hours || 'Круглосуточно, без выходных',
		'{{LEGAL}}': settings.legal || '',
	};
}

function applyTokens(html, map) {
	let out = html;
	for (const [key, value] of Object.entries(map)) out = out.split(key).join(value);
	return out;
}

const plain = (html) =>
	html
		.replace(/<[^>]+>/g, ' ')
		.replace(/&nbsp;/g, ' ')
		.replace(/&laquo;/g, '«')
		.replace(/&raquo;/g, '»')
		.replace(/&mdash;/g, '—')
		.replace(/\s+/g, ' ')
		.trim();

function item({
	id,
	title,
	slug,
	content = '',
	excerpt = '',
	type = 'post',
	status = 'publish',
	date,
	menuOrder = 0,
	meta = {},
	categories = [],
	terms = [],
	parent = 0,
}) {
	const metaXml = Object.entries(meta)
		.filter(([, value]) => value !== undefined && value !== null && value !== '')
		.map(
			([key, value]) =>
				`\t\t<wp:postmeta>\n\t\t\t<wp:meta_key>${cdata(key)}</wp:meta_key>\n\t\t\t<wp:meta_value>${cdata(value)}</wp:meta_value>\n\t\t</wp:postmeta>`,
		)
		.join('\n');

	const categoriesXml = categories
		.map((name) => `\t\t<category domain="category" nicename="${xml(slugify(name))}">${cdata(name)}</category>`)
		.join('\n');

	const termsXml = terms
		.map(
			(term) =>
				`\t\t<category domain="${xml(term.domain)}" nicename="${xml(term.nicename)}">${cdata(term.name)}</category>`,
		)
		.join('\n');

	return `\t<item>
\t\t<title>${cdata(title)}</title>
\t\t<link>${xml(`${BASE}/${slug}/`)}</link>
\t\t<pubDate>${new Date(date).toUTCString()}</pubDate>
\t\t<dc:creator>${cdata(AUTHOR)}</dc:creator>
\t\t<guid isPermaLink="false">${xml(`${BASE}/?p=${id}`)}</guid>
\t\t<description></description>
\t\t<content:encoded>${cdata(content)}</content:encoded>
\t\t<excerpt:encoded>${cdata(excerpt)}</excerpt:encoded>
\t\t<wp:post_id>${id}</wp:post_id>
\t\t<wp:post_date>${cdata(date)}</wp:post_date>
\t\t<wp:post_date_gmt>${cdata(date)}</wp:post_date_gmt>
\t\t<wp:comment_status>closed</wp:comment_status>
\t\t<wp:ping_status>closed</wp:ping_status>
\t\t<wp:post_name>${cdata(slug)}</wp:post_name>
\t\t<wp:status>${status}</wp:status>
\t\t<wp:post_parent>${parent}</wp:post_parent>
\t\t<wp:menu_order>${menuOrder}</wp:menu_order>
\t\t<wp:post_type>${type}</wp:post_type>
\t\t<wp:post_password></wp:post_password>
\t\t<wp:is_sticky>0</wp:is_sticky>
${categoriesXml}
${termsXml}
${metaXml}
\t</item>`;
}

function slugify(value) {
	const map = {
		а: 'a', б: 'b', в: 'v', г: 'g', д: 'd', е: 'e', ё: 'e', ж: 'zh', з: 'z', и: 'i',
		й: 'y', к: 'k', л: 'l', м: 'm', н: 'n', о: 'o', п: 'p', р: 'r', с: 's', т: 't',
		у: 'u', ф: 'f', х: 'h', ц: 'ts', ч: 'ch', ш: 'sh', щ: 'sch', ъ: '', ы: 'y', ь: '',
		э: 'e', ю: 'yu', я: 'ya',
	};
	return String(value)
		.toLowerCase()
		.split('')
		.map((char) => (char in map ? map[char] : char))
		.join('')
		.replace(/[^a-z0-9]+/g, '-')
		.replace(/^-+|-+$/g, '');
}

async function buildXml() {
	const data = JSON.parse(await readFile(path.join(THEME, 'content/seed-data.json'), 'utf8'));
	const settings = data.settings || {};
	const map = tokens(settings);
	const now = new Date();
	const date = now.toISOString().slice(0, 19).replace('T', ' ');

	const items = [];
	const pageIds = new Map();
	let id = 100;

	// --- Страницы ------------------------------------------------------------
	for (const [index, page] of data.pages.entries()) {
		id += 1;
		pageIds.set(page.slug, id);

		let html = '';
		if (page.content_file) {
			const file = path.join(THEME, 'content/pages', path.basename(page.content_file));
			if (existsSync(file)) html = applyTokens(await readFile(file, 'utf8'), map);
		} else if (page.content) {
			html = applyTokens(page.content, map);
		}

		items.push(
			item({
				id,
				title: page.title,
				slug: page.slug,
				content: html,
				excerpt: page.excerpt || '',
				type: 'page',
				date,
				menuOrder: index,
				meta: {
					...(page.template ? { _wp_page_template: page.template } : {}),
					...(page.meta_description ? { amb_meta_description: page.meta_description } : {}),
				},
			}),
		);
	}

	// --- Записи и кастомные типы --------------------------------------------
	for (const entry of data.items || []) {
		id += 1;
		const content = applyTokens(entry.content || '', map);
		items.push(
			item({
				id,
				title: entry.title,
				slug: entry.slug,
				content,
				excerpt: entry.excerpt || plain(content).slice(0, 180),
				type: entry.type === 'post' ? 'post' : entry.type,
				date,
				menuOrder: entry.order || 0,
				meta: {
					...Object.fromEntries(
						Object.entries(entry.meta || {}).map(([key, value]) => [
							key,
							Array.isArray(value) ? value.join('\n') : value,
						]),
					),
					...(entry.type === 'post'
						? { amb_meta_description: plain(content).slice(0, 158) }
						: {}),
				},
				categories: entry.category ? [entry.category] : entry.type === 'post' ? ['Новости'] : [],
			}),
		);
	}

	// --- Меню ----------------------------------------------------------------
	const menuStructure = [
		['vyvod-iz-zapoya', 'Вывод из запоя'],
		['kodirovanie-ot-alkogolya', 'Кодирование'],
		['lechenie-alkogolizma', 'Лечение алкоголизма'],
		['narkologicheskaya-pomosch', 'Наркология'],
		['lechenie-psihicheskih-rasstroystv', 'Психиатрия'],
		['ceny', 'Цены'],
		['news', 'Новости'],
		['kontakty', 'Контакты'],
	];

	for (const [slug, label] of menuStructure) {
		const pageId = pageIds.get(slug);
		if (!pageId) continue;
		id += 1;
		items.push(
			item({
				id,
				title: label,
				slug: `${slug}-menu`,
				type: 'nav_menu_item',
				date,
				menuOrder: menuStructure.indexOf([slug, label]) + 1,
				meta: {
					_menu_item_type: 'post_type',
					_menu_item_object: 'page',
					_menu_item_object_id: pageId,
					_menu_item_menu_item_parent: 0,
					_menu_item_url: '',
				},
				terms: [{ domain: 'nav_menu', nicename: 'glavnoe-menyu', name: 'Главное меню' }],
			}),
		);
	}

	return `<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
	xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"
	xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:wfw="http://wellformedweb.org/CommentAPI/"
	xmlns:dc="http://purl.org/dc/elements/1.1/"
	xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
	<title>${cdata(SITE_TITLE)}</title>
	<link>${xml(BASE)}</link>
	<description>${cdata('Наркологическая клиника в Омске')}</description>
	<pubDate>${now.toUTCString()}</pubDate>
	<language>ru-RU</language>
	<wp:wxr_version>1.2</wp:wxr_version>
	<wp:base_site_url>${xml(BASE)}</wp:base_site_url>
	<wp:base_blog_url>${xml(BASE)}</wp:base_blog_url>
	<wp:author>
		<wp:author_id>1</wp:author_id>
		<wp:author_login>${cdata(AUTHOR)}</wp:author_login>
		<wp:author_email>${cdata('admin@ambulatoriamed.ru')}</wp:author_email>
		<wp:author_display_name>${cdata('Администратор')}</wp:author_display_name>
		<wp:author_first_name></wp:author_first_name>
		<wp:author_last_name></wp:author_last_name>
	</wp:author>
	<wp:term>
		<wp:term_id>1</wp:term_id>
		<wp:term_taxonomy>nav_menu</wp:term_taxonomy>
		<wp:term_slug>glavnoe-menyu</wp:term_slug>
		<wp:term_name>${cdata('Главное меню')}</wp:term_name>
	</wp:term>
	<generator>https://wordpress.org/?v=6.6</generator>
${items.join('\n')}
</channel>
</rss>
`;
}

function zip(name, folder, entries) {
	const file = path.join(DIST, name);
	rmSyncSafe(file);
	try {
		execFileSync('zip', ['-r', '-q', file, ...entries], { cwd: folder });
		return file;
	} catch (error) {
		console.warn(`⚠️  не удалось создать ${name}: ${error.message}`);
		return null;
	}
}

function rmSyncSafe(file) {
	try {
		execFileSync('rm', ['-f', file]);
	} catch {
		/* ignore */
	}
}

async function main() {
	await mkdir(DIST, { recursive: true });

	const xmlText = await buildXml();
	await writeFile(path.join(DIST, 'content.xml'), xmlText, 'utf8');
	console.log(`▸ dist/content.xml — ${(xmlText.length / 1024).toFixed(0)} КБ`);

	// Тема и mu-plugins в zip (для загрузки через файловый менеджер Jino).
	const themeZip = zip('ambulatoria-med.zip', path.join(ROOT, 'wordpress/wp-content/themes'), [
		'ambulatoria-med',
	]);
	if (themeZip) console.log('▸ dist/ambulatoria-med.zip');

	const muZip = zip('mu-plugins.zip', MU, ['.']);
	if (muZip) console.log('▸ dist/mu-plugins.zip');

	// Один архив для загрузки: wp-content.zip = тема + mu-plugins в правильных папках.
	const staging = await mkdtemp(path.join(DIST, '.stage-'));
	await cp(
		path.join(ROOT, 'wordpress/wp-content/themes/ambulatoria-med'),
		path.join(staging, 'wp-content/themes/ambulatoria-med'),
		{ recursive: true }
	);
	await cp(MU, path.join(staging, 'wp-content/mu-plugins'), { recursive: true });
	// Запрет индексации статики: заголовок X-Robots-Tag для картинок и CSS.
	await cp(path.join(ROOT, 'deploy/wp-content.htaccess'), path.join(staging, 'wp-content/.htaccess'));
	const wpContentZip = zip('wp-content.zip', staging, ['wp-content']);
	if (wpContentZip) console.log('▸ dist/wp-content.zip (тема + mu-plugins одним архивом)');
	await rm(staging, { recursive: true, force: true });

	await cp(path.join(ROOT, 'deploy/wp-config-sample.php'), path.join(DIST, 'wp-config-sample.php'));
	await cp(path.join(ROOT, 'deploy/wp-config-sample.php'), path.join(DIST, 'wp-config.php'));

	await writeFile(
		path.join(DIST, 'ШАГ-ЗА-ШАГОМ.md'),
		[
			'# Стенд stand.iaglobus.ru — по шагам',
			'',
			'## В панели Jino (5 минут)',
			'',
			'1. **Домены → iaglobus.ru → Поддомены** → добавить `stand`.',
			'   Корень сайта: `/home/<логин>/iaglobus.ru/stand/`. Включить SSL (Let\'s Encrypt).',
			'2. **Базы данных MySQL** → создать базу `iaglobus_wp` (utf8mb4), пользователя и пароль записать.',
			'3. **Установка WordPress** (1 клик) в каталог `stand`, либо распаковать архив ядра',
			'   от Jino в этот каталог.',
			'4. Заменить `wp-config.php` файлом из этого пакета и вписать 4 строки базы',
			'   (DB_NAME, DB_USER, DB_PASSWORD, DB_HOST). Ключи-соли можно взять',
			'   на https://api.wordpress.org/secret-key/1.1/salt/',
			'5. В файловом менеджере открыть `stand/wp-content/` и распаковать туда',
			'   **wp-content.zip** — тема и mu-plugins встанут на свои места.',
			'',
			'## В админке WordPress',
			'',
			'6. `https://stand.iaglobus.ru/wp-admin/` → Внешний вид → Темы →',
			'   активировать **«Амбулатория здоровья»**.',
			'   При активации сами создаются страницы, меню и назначается главная.',
			'7. Если страниц нет: **Инструменты → «Амбулатория: контент» → «Заполнить сайт»**.',
			'8. **Настройки → Постоянные ссылки** → «Название записи» → Сохранить.',
			'9. Завести пользователя `ambagent` с ролью **Редактор** и пароль приложения',
			'   (Пользователи → Профиль → Пароли приложений) — им правит ИИ-агент.',
			'',
			'## Проверка',
			'',
			'- `/` , `/kodirovanie-ot-alkogolya/`, `/lechenie-alkogolizma/`,',
			'  `/narkologicheskaya-pomosch/`, `/lechenie-psihicheskih-rasstroystv/` — открываются;',
			'- `robots.txt` → `Disallow: /`, в заголовках `X-Robots-Tag: noindex` (стенд не индексируется);',
			'- на телефоне меню, кнопки «Бесплатная консультация» и формы открываются.',
			'',
			'## Правка прямо на сайте',
			'',
			'- **Страницы → страница → блок «Разметка страницы (из референса)»** — меняете текст,',
			'  «Обновить». Правка хранится в базе и перекрывает файл темы.',
			'- Сброс: ссылка **«Сбросить правку разметки»** в списке страниц.',
			'- ИИ-агент правит то же поле: `ambagent html <slug> --file page.html`',
			'  (или `--save`, `--reset`).',
			'',
			'## Автовыкладка обновлений из GitHub',
			'',
			'Settings → Secrets and variables → Actions: `FTP_HOST`, `FTP_USER`,',
			'`FTP_PASSWORD`, `FTP_PATH` (= `/iaglobus.ru/stand/wp-content`).',
			'Дальше: Actions → **deploy** → Run workflow → `theme+mu`.',
			'',
			`Собрано: ${new Date().toISOString()}`,
			'',
		].join('\n'),
		'utf8'
	);
	console.log('▸ dist/ШАГ-ЗА-ШАГОМ.md');
	await cp(path.join(ROOT, 'deploy/README.md'), path.join(DIST, 'УСТАНОВКА.md'));
	await cp(path.join(ROOT, 'deploy/ХОСТИНГ-ШАГ-ЗА-ШАГОМ.md'), path.join(DIST, 'ХОСТИНГ-ШАГ-ЗА-ШАГОМ.md'));
	await cp(path.join(ROOT, 'deploy/htaccess-noindex.txt'), path.join(DIST, 'htaccess-noindex.txt'));
	await cp(path.join(ROOT, 'deploy/ПРОЧТИ-МЕНЯ.txt'), path.join(DIST, 'ПРОЧТИ-МЕНЯ.txt'));
	console.log('▸ dist/ПРОЧТИ-МЕНЯ.txt');

	await writeFile(
		path.join(DIST, 'INSTALL.txt'),
		[
			'Пакет сайта «Амбулатория здоровья» (WordPress + тема в дизайне референса)',
			'',
			'Быстрый путь:',
			'1. В панели хостинга: 1 клик → установить WordPress (PHP 8.1+, MySQL 5.7+/MariaDB 10.3+).',
			'2. Загрузить ambulatoria-med.zip в wp-content/themes/ и распаковать.',
			'3. Загрузить mu-plugins.zip в wp-content/mu-plugins/ и распаковать.',
			'4. Внешний вид → Темы → активировать «Амбулатория здоровья».',
			'   При активации тема сама создаёт страницы, меню и назначает главную.',
			'5. Если страницы не появились: Инструменты → «Амбулатория: контент» → «Заполнить сайт».',
			'6. Настройки → Постоянные ссылки → «Название записи» (сохранить).',
			'',
			'Правка страниц прямо на сайте:',
			'   Страницы → нужная страница → блок «Разметка страницы (из референса)».',
			'   Правка хранится в базе и перекрывает файл темы.',
			'   Сброс — ссылка «Сбросить правку разметки» в списке страниц.',
			'',
			'Что внутри:',
			'   ambulatoria-med.zip — тема: шапка/подвал и 1,2 МБ CSS референса, 48 изображений,',
			'   5 страниц в дизайне референса (главная + 4 услуги), прежние страницы темы.',
			'   mu-plugins.zip — динамический хост, приватный режим, защита, API агента.',
			'   wp-config-sample.php — шаблон конфигурации (константы приватности уже есть).',
			'   content.xml — необязательный импорт контента (тема создаёт его сама).',
			'',
			`Базовый адрес в контенте: ${BASE}`,
			'Если домен другой — перезапустить: SITE_URL=https://ваш-домен npm run export,',
			'или заменить адреса в базе (плагин Better Search Replace).',
			'',
			`Собрано: ${new Date().toISOString()}`,
			'',
		].join('\n'),
		'utf8',
	);
	console.log('▸ dist/INSTALL.txt');
	console.log('\n✅ Готово. Каталог dist/ можно загружать на хостинг.');
}

main().catch((error) => {
	console.error('❌', error);
	process.exit(1);
});
