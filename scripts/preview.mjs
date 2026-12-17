#!/usr/bin/env node
/**
 * Превью-режим: WordPress на 9401 + прокси на 9400.
 *
 * Прокси подменяет в ответах сохранённый адрес сайта на тот Host,
 * по которому пришёл запрос. Поэтому превью открывается по любому адресу
 * (в том числе после перезапуска песочницы, когда домен меняется).
 *
 *   npm run preview
 */
import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const WP_PORT = process.env.WP_PORT || '9401';
const PREVIEW_PORT = process.env.PREVIEW_PORT || '9400';

const children = [];

function run(command, args, env) {
	const child = spawn(command, args, {
		cwd: ROOT,
		stdio: 'inherit',
		env: { ...process.env, ...env },
	});
	children.push(child);
	child.on('exit', (code) => {
		if (code && code !== 0) {
			console.error(`▸ процесс ${command} ${args.join(' ')} завершился с кодом ${code}`);
		}
	});
	return child;
}

function shutdown() {
	for (const child of children) {
		child.kill('SIGTERM');
	}
	setTimeout(() => process.exit(0), 500);
}

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);

console.log(`▸ WordPress: порт ${WP_PORT}, превью-прокси: порт ${PREVIEW_PORT}`);

run('npm', ['run', 'dev'], { PORT: WP_PORT, SITE_URL: '' });
run(process.execPath, ['scripts/preview-proxy.mjs'], { WP_PORT, PREVIEW_PORT });
