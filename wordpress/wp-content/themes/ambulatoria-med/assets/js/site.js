/**
 * Амбулатория здоровья — фронтенд-скрипты.
 * Без зависимостей, ~7 КБ, всё прогрессивно улучшается.
 */
(function () {
	'use strict';

	var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---------------------------------------------------------------------
	 * 1. Мобильное меню
	 * ------------------------------------------------------------------- */
	function initNav() {
		var toggle = document.querySelector('[data-nav-toggle]');
		var nav = document.querySelector('[data-mobile-nav]');
		if (!toggle || !nav) return;

		function open() {
			nav.classList.add('is-open');
			nav.setAttribute('aria-hidden', 'false');
			toggle.setAttribute('aria-expanded', 'true');
			document.body.classList.add('nav-open');
			var close = nav.querySelector('[data-nav-close]');
			if (close) close.focus();
		}

		function close() {
			nav.classList.remove('is-open');
			nav.setAttribute('aria-hidden', 'true');
			toggle.setAttribute('aria-expanded', 'false');
			document.body.classList.remove('nav-open');
			toggle.focus();
		}

		toggle.addEventListener('click', function () {
			if (nav.classList.contains('is-open')) close();
			else open();
		});

		nav.addEventListener('click', function (event) {
			if (event.target.closest('[data-nav-close]')) close();
		});

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && nav.classList.contains('is-open')) close();
		});
	}

	/* ---------------------------------------------------------------------
	 * 2. Анимация появления секций
	 * ------------------------------------------------------------------- */
	function initReveal() {
		var nodes = document.querySelectorAll('[data-reveal]');
		if (!nodes.length) return;
		if (reduceMotion || !('IntersectionObserver' in window)) {
			nodes.forEach(function (node) { node.classList.add('is-visible'); });
			return;
		}
		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-visible');
					observer.unobserve(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });

		nodes.forEach(function (node, index) {
			node.style.transitionDelay = Math.min(index % 6, 5) * 40 + 'ms';
			observer.observe(node);
		});
	}

	/* ---------------------------------------------------------------------
	 * 3. Калькулятор стоимости
	 * ------------------------------------------------------------------- */
	function initCalc() {
		document.querySelectorAll('[data-calc]').forEach(function (root) {
			var config;
			try {
				config = JSON.parse(root.getAttribute('data-calc'));
			} catch (error) {
				return;
			}
			if (!config || !Array.isArray(config.steps)) return;

			var steps = Array.prototype.slice.call(root.querySelectorAll('.calc__step'));
			var dots = Array.prototype.slice.call(root.querySelectorAll('.calc__dot'));
			var next = root.querySelector('[data-calc-next]');
			var back = root.querySelector('[data-calc-back]');
			var currentLabel = root.querySelector('[data-calc-current]');
			var priceLabel = root.querySelector('[data-calc-price]');
			var programLabel = root.querySelector('[data-calc-program]');
			var index = 0;

			function formatPrice(value) {
				return Math.round(value).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
			}

			function recalc() {
				var price = Number(config.base) || 0;
				var program = '';
				config.steps.forEach(function (step) {
					var chosen = root.querySelector('input[name="calc-' + step.id + '"]:checked');
					if (chosen) {
						price *= Number(chosen.getAttribute('data-k')) || 1;
						program = chosen.getAttribute('data-program') || program;
					}
				});
				price = Math.round(price / 100) * 100;
				if (priceLabel) priceLabel.textContent = formatPrice(price);
				if (programLabel) {
					programLabel.textContent = program
						? 'Программа «' + program + '»'
						: 'Выберите параметры — подберём программу';
				}
			}

			function show(target) {
				index = Math.max(0, Math.min(steps.length - 1, target));
				steps.forEach(function (step, i) {
					step.classList.toggle('is-active', i === index);
				});
				dots.forEach(function (dot, i) {
					dot.classList.toggle('is-done', i < index);
					dot.classList.toggle('is-active', i === index);
				});
				if (back) back.hidden = index === 0;
				if (next) next.textContent = index === steps.length - 1 ? 'Показать итог' : 'Далее';
				if (currentLabel) currentLabel.textContent = String(index + 1);
				recalc();
			}

			root.addEventListener('change', function (event) {
				if (!event.target.matches('input[type="radio"]')) return;
				recalc();
				if (index < steps.length - 1) {
					window.setTimeout(function () { show(index + 1); }, 220);
				}
			});

			if (next) {
				next.addEventListener('click', function () {
					if (index === steps.length - 1) {
						var aside = root.querySelector('.calc__aside');
						if (aside) {
							aside.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
							aside.animate(
								[{ transform: 'scale(1)' }, { transform: 'scale(1.02)' }, { transform: 'scale(1)' }],
								{ duration: 420, easing: 'ease-out' }
							);
						}
						return;
					}
					show(index + 1);
				});
			}

			if (back) back.addEventListener('click', function () { show(index - 1); });

			show(0);
		});
	}

	/* ---------------------------------------------------------------------
	 * 4. Содержание статьи (TOC) из заголовков H2
	 * ------------------------------------------------------------------- */
	function initToc() {
		var containers = document.querySelectorAll('[data-amb-toc]');
		if (!containers.length) return;

		var scope = document.querySelector('.prose') || document.querySelector('.entry-content');
		if (!scope) {
			containers.forEach(function (c) { c.parentNode && c.parentNode.removeChild(c); });
			return;
		}

		var headings = Array.prototype.slice.call(scope.querySelectorAll('h2')).filter(function (heading) {
			return heading.textContent.trim().length > 0;
		});

		if (headings.length < 3) {
			containers.forEach(function (c) { c.parentNode && c.parentNode.removeChild(c); });
			return;
		}

		var slugger = {};
		headings.forEach(function (heading, i) {
			if (!heading.id) {
				var base = heading.textContent.trim().toLowerCase()
					.replace(/[^\w\u0400-\u04FF\s-]/g, '')
					.replace(/\s+/g, '-')
					.substring(0, 48) || 'section';
				var slug = base;
				while (slugger[slug]) { slug = base + '-' + i; }
				slugger[slug] = true;
				heading.id = slug;
			}
		});

		containers.forEach(function (container) {
			var list = container.querySelector('ol');
			if (!list) return;
			list.innerHTML = '';
			headings.forEach(function (heading) {
				var li = document.createElement('li');
				var link = document.createElement('a');
				link.href = '#' + heading.id;
				link.textContent = heading.textContent.trim();
				li.appendChild(link);
				list.appendChild(li);
			});
		});

		// Подсветка активного пункта
		if (!('IntersectionObserver' in window)) return;
		var links = {};
		document.querySelectorAll('[data-amb-toc] a').forEach(function (link) {
			links[link.getAttribute('href').slice(1)] = link;
		});
		var spy = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (!entry.isIntersecting) return;
				Object.keys(links).forEach(function (key) {
					links[key].style.fontWeight = key === entry.target.id ? '750' : '';
					links[key].style.color = key === entry.target.id ? 'var(--brand)' : '';
				});
			});
		}, { rootMargin: '-20% 0px -70% 0px' });

		headings.forEach(function (heading) { spy.observe(heading); });
	}

	/* ---------------------------------------------------------------------
	 * 5. Просмотр сертификатов
	 * ------------------------------------------------------------------- */
	function initLightbox() {
		var triggers = document.querySelectorAll('[data-lightbox]');
		if (!triggers.length || typeof HTMLDialogElement === 'undefined') return;

		var dialog = document.createElement('dialog');
		dialog.className = 'lightbox';
		dialog.innerHTML =
			'<div class="lightbox__inner">' +
			'<img alt="" style="width:100%;border-radius:12px">' +
			'<div class="lightbox__caption"></div>' +
			'<button type="button" class="btn btn--ghost btn--sm lightbox__close">Закрыть</button>' +
			'</div>';
		document.body.appendChild(dialog);

		var img = dialog.querySelector('img');
		var caption = dialog.querySelector('.lightbox__caption');

		triggers.forEach(function (trigger) {
			trigger.addEventListener('click', function (event) {
				event.preventDefault();
				var src = trigger.getAttribute('data-lightbox');
				if (!src) return;
				img.src = src;
				img.alt = trigger.getAttribute('data-caption') || 'Документ';
				caption.textContent = trigger.getAttribute('data-caption') || '';
				if (typeof dialog.showModal === 'function') dialog.showModal();
			});
		});

		dialog.addEventListener('click', function (event) {
			if (event.target === dialog || event.target.closest('.lightbox__close')) dialog.close();
		});
	}

	/* ---------------------------------------------------------------------
	 * 6. Тень у шапки при скролле
	 * ------------------------------------------------------------------- */
	function initHeaderShadow() {
		var header = document.querySelector('.site-header');
		if (!header) return;
		var onScroll = function () {
			header.style.boxShadow = window.scrollY > 8 ? '0 12px 30px -24px rgba(11,27,43,.6)' : 'none';
		};
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	/* ---------------------------------------------------------------------
	 * 7. Цели для аналитики (можно подключить Метрику/GA)
	 * ------------------------------------------------------------------- */
	function initGoals() {
		document.addEventListener('click', function (event) {
			var target = event.target.closest('[data-amb-goal]');
			if (!target) return;
			var goal = target.getAttribute('data-amb-goal');
			if (typeof window.ym === 'function' && window.AMB_METRIKA_ID) {
				window.ym(window.AMB_METRIKA_ID, 'reachGoal', goal);
			}
			if (typeof window.gtag === 'function') {
				window.gtag('event', goal, { event_category: 'contact' });
			}
			document.dispatchEvent(new CustomEvent('amb:goal', { detail: { goal: goal } }));
		});
	}

	function boot() {
		initNav();
		initReveal();
		initCalc();
		initToc();
		initLightbox();
		initHeaderShadow();
		initGoals();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
