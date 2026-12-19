#!/usr/bin/env node
/**
 * Проверка контента без WordPress: HTML-структура страниц, JSON, ссылки на файлы.
 *
 *   npm run check:content
 */
import { readFile, readdir } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const THEME = path.join(ROOT, 'wordpress/wp-content/themes/ambulatoria-med');
const PAGES = path.join(THEME, 'content/pages');

const VOID = new Set([
	'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta',
	'param', 'source', 'track', 'wbr',
]);

const TOKENS = new Set([
	'{{THEME_URI}}', '{{HOME}}', '{{PHONE}}', '{{PHONE_HREF}}', '{{PHONE2}}',
	'{{PHONE2_HREF}}', '{{ADDRESS}}', '{{EMAIL}}', '{{HOURS}}', '{{LEGAL}}',
]);

const problems = [];
const fail = (message) => problems.push(message);

/** Грубая, но полезная проверка баланса тегов. */
function checkTags(name, html) {
	const stack = [];
	const regex = /<(\/?)([a-zA-Z0-9]+)([^>]*?)(\/?)>/g;
	let match;

	while ((match = regex.exec(html))) {
		const [, closing, tag, attrs, selfClosing] = match;
		const lower = tag.toLowerCase();
		if (VOID.has(lower) || selfClosing === '/' || lower === '!doctype') continue;

		if (closing) {
			const last = stack.pop();
			if (last !== lower) {
				fail(`${name}: </${lower}> не совпадает с <${last ?? '—'}>`);
				return;
			}
		} else {
			stack.push(lower);
		}

		for (const token of attrs.match(/\{\{[A-Z0-9_]+\}\}/g) || []) {
			if (!TOKENS.has(token)) fail(`${name}: неизвестный токен ${token}`);
		}
	}

	if (stack.length) fail(`${name}: не закрыты теги ${stack.join(', ')}`);
}

function checkLinks(name, html) {
	const regex = /(?:src|href)="([^"]+)"/g;
	let match;
	while ((match = regex.exec(html))) {
		const url = match[1];
		if (/^(https?:|tel:|mailto:|#|\{\{|\/|data:)/.test(url)) continue;
		const local = path.join(THEME, 'assets', url.replace(/^\.?\//, ''));
		if (!existsSync(local) && !url.includes('{{')) {
			fail(`${name}: файл не найден — ${url}`);
		}
	}
}

async function main() {
	// --- seed-data.json -----------------------------------------------------
	const seedPath = path.join(THEME, 'content/seed-data.json');
	let seed;
	try {
		seed = JSON.parse(await readFile(seedPath, 'utf8'));
	} catch (error) {
		fail(`seed-data.json: невалидный JSON — ${error.message}`);
		return report();
	}

	if (!Array.isArray(seed.pages) || seed.pages.length === 0) fail('seed-data.json: нет страниц');
	if (!Array.isArray(seed.items)) fail('seed-data.json: нет items');

	// --- страницы -----------------------------------------------------------
	const files = (await readdir(PAGES)).filter((file) => file.endsWith('.html'));

	for (const page of seed.pages) {
		if (page.content_file && !files.includes(page.content_file)) {
			fail(`seed-data.json: нет файла ${page.content_file}`);
		}
	}

	for (const file of files) {
		const html = await readFile(path.join(PAGES, file), 'utf8');
		checkTags(file, html);
		checkLinks(file, html);

		for (const token of html.match(/\{\{[A-Z0-9_]+\}\}/g) || []) {
			if (!TOKENS.has(token)) fail(`${file}: неизвестный токен ${token}`);
		}

		const h1 = (html.match(/<h1[\s>]/g) || []).length;
		if (h1 > 1) fail(`${file}: ${h1} тегов <h1>`);
		if (/_next|undefined|NaN|lorem ipsum/i.test(html)) fail(`${file}: похоже на мусорный текст`);

		const used = new Set(
			Array.from(html.matchAll(/class="([^"]+)"/g)).flatMap(([, value]) => value.split(/\s+/)),
		);
		seed.classes = seed.classes || new Set();
		used.forEach((name) => seed.classes.add(name));
	}

	// --- стили: все ли классы описаны --------------------------------------
	const css = await readFile(path.join(THEME, 'style.css'), 'utf8');
	const known = new Set(Array.from(css.matchAll(/\.([a-zA-Z0-9_-]+)/g)).map(([, name]) => name));
	const templateCss = ['amb-container', 'amb-section', 'btn', 'hero'];
	const ignore = new Set(templateCss.concat(['wp-block-heading', 'is-style-amb-price']));

	const missing = [...(seed.classes || [])].filter(
		(name) => !known.has(name) && !ignore.has(name) && !name.startsWith('wp-'),
	);
	if (missing.length) {
		console.warn(`⚠️  классы без стилей (${missing.length}): ${missing.slice(0, 15).join(', ')}`);
	}

	report();
}

function report() {
	if (!problems.length) {
		console.log('✅ Контент в порядке: HTML сбалансирован, файлы и JSON на месте.');
		return;
	}

	console.error(`❌ Найдено проблем: ${problems.length}`);
	for (const problem of problems.slice(0, 40)) console.error('   ·', problem);
	process.exitCode = 1;
}

main().catch((error) => {
	console.error('❌', error);
	process.exit(1);
});
