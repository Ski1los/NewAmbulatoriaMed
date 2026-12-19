#!/usr/bin/env node
/**
 * Локальный запуск WordPress без MySQL и без установки PHP.
 *
 * Скачивает ядро WordPress с GitHub, подключает тему и mu-plugins из репозитория,
 * поднимает Playground-сервер на WASM-PHP + SQLite и применяет blueprint
 * (установка, активация темы, импорт демо-контента, создание администратора).
 *
 * Использование:
 *   npm run dev                 # http://localhost:9400
 *   PORT=8080 npm run dev
 *   SITE_URL=https://... npm run dev
 *   npm run dev:reset           # пересоздать базу (сброс контента)
 */

import { createWriteStream, existsSync, mkdirSync, rmSync, symlinkSync, lstatSync, copyFileSync } from 'node:fs';
import { Readable } from 'node:stream';
import { pipeline } from 'node:stream/promises';
import { spawn, execFileSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const RUNTIME = path.join(ROOT, '.wp-runtime');
const WP_DIR = path.join(RUNTIME, 'wordpress');
const WP_VERSION = process.env.WP_VERSION || '7.1.5';
const PORT = process.env.PORT || '9400';
const args = process.argv.slice(2);
const RESET = args.includes('--reset');

const log = (msg) => console.log(`\x1b[36m▸\x1b[0m ${msg}`);

async function download(url, destination) {
	const response = await fetch(url, { redirect: 'follow' });
	if (!response.ok) throw new Error(`Не удалось скачать ${url}: ${response.status}`);
	await pipeline(Readable.fromWeb(response.body), createWriteStream(destination));
}

async function ensureCore() {
	const marker = path.join(WP_DIR, 'wp-includes', 'version.php');

	if (existsSync(marker)) {
		log(`Ядро WordPress найдено: ${WP_DIR}`);
		return;
	}

	log(`Скачиваю WordPress ${WP_VERSION} с github.com/WordPress/WordPress…`);
	mkdirSync(RUNTIME, { recursive: true });
	const archive = path.join(RUNTIME, `wordpress-${WP_VERSION}.tar.gz`);
	await download(`https://codeload.github.com/WordPress/WordPress/tar.gz/refs/tags/${WP_VERSION}`, archive);

	log('Распаковываю…');
	execFileSync('tar', ['-xzf', archive, '-C', RUNTIME]);
	const extracted = path.join(RUNTIME, `WordPress-${WP_VERSION}`);
	execFileSync('mv', [extracted, WP_DIR]);
	rmSync(archive, { force: true });
}

function link(target, linkPath) {
	try {
		if (lstatSync(linkPath)) rmSync(linkPath, { recursive: true, force: true });
	} catch {
		/* пути нет — ок */
	}
	mkdirSync(path.dirname(linkPath), { recursive: true });
	symlinkSync(target, linkPath, 'dir');
}

function wireTheme() {
	const themeSrc = path.join(ROOT, 'wordpress/wp-content/themes/ambulatoria-med');
	link(themeSrc, path.join(WP_DIR, 'wp-content/themes/ambulatoria-med'));

	const muSrc = path.join(ROOT, 'wordpress/wp-content/mu-plugins');
	const muDest = path.join(WP_DIR, 'wp-content/mu-plugins');
	mkdirSync(muDest, { recursive: true });
	for (const file of execFileSync('ls', [muSrc]).toString().trim().split('\n')) {
		link(path.join(muSrc, file), path.join(muDest, file));
	}
	log('Тема и mu-plugins подключены символическими ссылками');
}

function resetSite() {
	rmSync(path.join(WP_DIR, 'wp-config.php'), { force: true });
	rmSync(path.join(WP_DIR, 'wp-content/database'), { recursive: true, force: true });
	rmSync(path.join(WP_DIR, 'wp-content/db.php'), { force: true });
	log('База и конфигурация удалены — будет чистая установка');
}

function start() {
	const cli = path.join(ROOT, 'node_modules/.bin/wp-playground-cli');
	const bin = existsSync(cli) ? cli : 'npx';
	const cliArgs = [
		'server',
		'--port', PORT,
		'--auto-mount', WP_DIR,
		'--follow-symlinks',
		'--wordpress-install-mode', 'install-from-existing-files-if-needed',
		'--blueprint', path.join(ROOT, 'playground/blueprint.json'),
		'--verbosity', 'normal',
	];

	if (!existsSync(cli)) cliArgs.unshift('--yes', '@wp-playground/cli@3.1.71');

	if (process.env.SITE_URL) {
		cliArgs.push('--site-url', process.env.SITE_URL);
	}

	log(`Запускаю сервер на http://localhost:${PORT}`);
	const child = spawn(bin, cliArgs, { stdio: 'inherit', cwd: ROOT });
	child.on('exit', (code) => process.exit(code ?? 0));
}

(async () => {
	try {
		await ensureCore();
		wireTheme();
		if (RESET) resetSite();
		start();
	} catch (error) {
		console.error('Ошибка запуска:', error.message);
		process.exit(1);
	}
})();
