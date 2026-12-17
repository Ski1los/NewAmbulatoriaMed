#!/usr/bin/env node
/**
 * Прокси для превью: делает сайт независимым от адреса песочницы.
 *
 * Зачем: WordPress хранит абсолютные ссылки (WP_HOME). Если превью-адрес
 * изменился, все ссылки и ассеты начинают вести на старый домен.
 * Прокси принимает запрос на порт 9400, отдаёт его WordPress'у и подменяет
 * в ответе старый адрес на тот Host, по которому пришёл запрос.
 *
 *   WP_PORT=9401 PREVIEW_PORT=9400 node scripts/preview-proxy.mjs
 */
import http from 'node:http';

const PREVIEW_PORT = Number(process.env.PREVIEW_PORT || 9400);
const WP_PORT = Number(process.env.WP_PORT || 9401);
const WP_HOST = process.env.WP_HOST || '127.0.0.1';
const EXTRA_ORIGINS = (process.env.REPLACE_ORIGINS || '')
	.split(',')
	.map((value) => value.trim())
	.filter(Boolean);

/** Адреса, которые встречаются в HTML WordPress и подлежат замене. */
function origins(requestHost, scheme) {
	return [
		...EXTRA_ORIGINS,
		`${scheme}://${requestHost}`,
		`http://${requestHost}`,
		`https://${requestHost}`,
		`http://${WP_HOST}:${WP_PORT}`,
		`http://localhost:${WP_PORT}`,
	];
}

const TEXTUAL = /^(text\/|application\/(json|javascript|xml|rss\+xml|ld\+json)|image\/svg\+xml)/i;

const server = http.createServer((req, res) => {
	const forwardedHost = (req.headers['x-forwarded-host'] || req.headers.host || '')
		.toString()
		.split(',')[0]
		.trim();
	const scheme = (req.headers['x-forwarded-proto'] || 'https').toString().split(',')[0].trim();

	const headers = { ...req.headers, 'accept-encoding': 'identity', host: forwardedHost };
	delete headers['content-length'];
	delete headers.connection;

	const upstream = http.request(
		{ host: WP_HOST, port: WP_PORT, method: req.method, path: req.url, headers },
		(up) => {
			const type = String(up.headers['content-type'] || '');
			const outHeaders = { ...up.headers };

			// редиректы внутри WordPress тоже должны вести на актуальный адрес
			if (outHeaders.location) {
				outHeaders.location = rewrite(String(outHeaders.location), forwardedHost, scheme);
			}

			if (!TEXTUAL.test(type)) {
				res.writeHead(up.statusCode || 502, outHeaders);
				up.pipe(res);
				return;
			}

			const chunks = [];
			up.on('data', (chunk) => chunks.push(chunk));
			up.on('end', () => {
				let body = Buffer.concat(chunks).toString('utf8');
				body = rewrite(body, forwardedHost, scheme);
				const buffer = Buffer.from(body, 'utf8');
				outHeaders['content-length'] = String(buffer.length);
				delete outHeaders['content-encoding'];
				delete outHeaders['transfer-encoding'];
				res.writeHead(up.statusCode || 502, outHeaders);
				res.end(buffer);
			});
		}
	);

	upstream.on('error', (error) => {
		res.writeHead(502, { 'content-type': 'text/plain; charset=utf-8' });
		res.end(`WordPress недоступен: ${error.message}\n`);
	});

	if (req.method === 'GET' || req.method === 'HEAD') {
		upstream.end();
	} else {
		req.pipe(upstream);
	}
});

function rewrite(text, host, scheme) {
	if (!host) return text;
	let out = text;
	const target = `${scheme === 'https' ? 'https' : 'http'}://${host}`;
	for (const origin of origins(host, scheme)) {
		if (origin.endsWith(`://${host}`)) continue;
		out = out.split(origin).join(target);
	}
	return out;
}

server.listen(PREVIEW_PORT, '0.0.0.0', () => {
	console.log(`▸ Превью-прокси: http://0.0.0.0:${PREVIEW_PORT} → WordPress ${WP_HOST}:${WP_PORT}`);
	console.log('  ссылки подстраиваются под Host запроса');
});
