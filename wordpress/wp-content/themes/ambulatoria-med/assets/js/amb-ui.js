/**
 * Амбулатория здоровья — шапка, меню, модальное окно заявки, подвал.
 *
 * Без зависимостей. Меню на десктопе раскрывается и без JS (`:hover`,
 * `:focus-within`); скрипт добавляет мобильную панель, аккордеон услуг,
 * подсветку текущей страницы и приём заявок.
 */
(function () {
	'use strict';

	var doc = document;
	var body = doc.body;
	var leadApi = window.ambLeadApi || '';

	/* ------------------------------------------------------------------
	 * Текущая страница в меню и подвале
	 * ---------------------------------------------------------------- */
	function normalize(path) {
		if (!path) return '/';
		var clean = path.split('?')[0].split('#')[0];
		if (clean.length > 1) clean = clean.replace(/\/+$/, '');
		return clean === '' ? '/' : clean;
	}

	function markCurrent() {
		var here = normalize(window.location.pathname);
		var links = doc.querySelectorAll('.amb-nav a[href], .amb-footer a[href]');

		Array.prototype.forEach.call(links, function (link) {
			var href = link.getAttribute('href') || '';
			if (href.charAt(0) !== '/') return;

			if (normalize(href) === here) {
				link.classList.add('is-current');
				link.setAttribute('aria-current', 'page');

				var item = link.closest('.amb-nav__item');
				if (item) item.classList.add('is-current');
			}
		});

		var subCurrent = doc.querySelector('.amb-nav__sub a.is-current');
		if (subCurrent) {
			var parentItem = subCurrent.closest('.amb-nav__item');
			if (parentItem) {
				var parentToggle = parentItem.querySelector('.amb-nav__toggle');
				if (parentToggle) parentToggle.classList.add('is-current');
			}
		}
	}

	/* ------------------------------------------------------------------
	 * Мобильная панель
	 * ---------------------------------------------------------------- */
	var burger = doc.getElementById('ambBurger');
	var nav = doc.getElementById('ambNav');
	var overlay = doc.getElementById('ambOverlay');
	var closeBtn = doc.getElementById('ambNavClose');

	function isNavOpen() {
		return body.classList.contains('amb-nav-open');
	}

	function openNav() {
		if (!nav) return;
		body.classList.add('amb-nav-open');
		if (burger) burger.setAttribute('aria-expanded', 'true');
		if (overlay) overlay.hidden = false;
		nav.setAttribute('aria-hidden', 'false');

		var first = nav.querySelector('.amb-nav__link, .amb-nav__toggle');
		if (first && window.innerWidth <= 1024) {
			window.setTimeout(function () {
				first.focus({ preventScroll: true });
			}, 200);
		}
	}

	function closeNav(restoreFocus) {
		if (!isNavOpen()) return;
		body.classList.remove('amb-nav-open');
		if (burger) {
			burger.setAttribute('aria-expanded', 'false');
			if (restoreFocus) burger.focus({ preventScroll: true });
		}
		if (overlay) overlay.hidden = true;
	}

	if (burger) {
		burger.addEventListener('click', function () {
			if (isNavOpen()) closeNav(true);
			else openNav();
		});
	}

	if (closeBtn) closeBtn.addEventListener('click', function () { closeNav(true); });
	if (overlay) overlay.addEventListener('click', function () { closeNav(true); });

	if (nav) {
		nav.addEventListener('click', function (event) {
			var target = event.target;
			if (target && target.tagName === 'A' && window.innerWidth <= 1024) {
				closeNav(false);
			}
		});
	}

	var resizeTimer = null;
	window.addEventListener('resize', function () {
		window.clearTimeout(resizeTimer);
		resizeTimer = window.setTimeout(function () {
			if (window.innerWidth > 1024 && isNavOpen()) closeNav(false);
		}, 150);
	});

	/* ------------------------------------------------------------------
	 * Аккордеон «Услуги»
	 * ---------------------------------------------------------------- */
	var toggles = doc.querySelectorAll('.amb-nav__toggle');

	Array.prototype.forEach.call(toggles, function (toggle) {
		toggle.addEventListener('click', function () {
			var expanded = toggle.getAttribute('aria-expanded') === 'true';

			Array.prototype.forEach.call(toggles, function (other) {
				if (other !== toggle) other.setAttribute('aria-expanded', 'false');
			});

			toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
		});
	});

	/* ------------------------------------------------------------------
	 * Заявки: общая отправка для форм на странице и для модального окна
	 * ---------------------------------------------------------------- */
	function digitsOf(value) {
		return (value || '').replace(/\D+/g, '');
	}

	function showMessage(container, text, isError) {
		var box = container.querySelector('.amb-form-msg');
		if (!box) {
			box = doc.createElement('p');
			box.className = 'amb-form-msg';
			box.setAttribute('role', 'status');
			container.appendChild(box);
		}
		box.textContent = text;
		box.classList.toggle('is-error', !!isError);
		box.classList.toggle('is-ok', !isError);
		box.hidden = false;
	}

	function postLead(phone) {
		if (!leadApi) {
			return Promise.reject(new Error('no-endpoint'));
		}

		return window.fetch(leadApi, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				phone: phone,
				page: doc.title,
				url: window.location.href,
				// Подпись формы и поле-ловушка для ботов (проверяются на сервере).
				token: window.ambLeadToken || '',
				company: ''
			})
		}).then(function (response) {
			return response.json().catch(function () { return {}; }).then(function (data) {
				return { ok: response.ok, data: data };
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Формы на странице
	 * ---------------------------------------------------------------- */
	function wireForms() {
		var forms = doc.querySelectorAll('form');

		Array.prototype.forEach.call(forms, function (form) {
			if (form.closest('.amb-modal')) return;

			var phone = form.querySelector('input[type="tel"], input[name*="phone"]');
			if (!phone || form.dataset.ambForm === '1') return;
			form.dataset.ambForm = '1';

			var checkbox = form.querySelector('.contact-checkbox');
			if (checkbox) {
				checkbox.setAttribute('role', 'checkbox');
				checkbox.setAttribute('tabindex', '0');
				checkbox.setAttribute('aria-checked', checkbox.classList.contains('active') ? 'true' : 'false');

				var toggle = function () {
					var on = checkbox.classList.toggle('active');
					checkbox.setAttribute('aria-checked', on ? 'true' : 'false');
				};

				checkbox.addEventListener('click', toggle);
				checkbox.addEventListener('keydown', function (event) {
					if (event.key === ' ' || event.key === 'Enter') {
						event.preventDefault();
						toggle();
					}
				});
			}

			form.addEventListener('submit', function (event) {
				event.preventDefault();

				if (digitsOf(phone.value).length < 10) {
					showMessage(form, 'Проверьте номер телефона: нужно 11 цифр.', true);
					phone.focus();
					return;
				}

				if (checkbox && !checkbox.classList.contains('active')) {
					showMessage(form, 'Отметьте согласие на обработку персональных данных.', true);
					return;
				}

				var button = form.querySelector('button[type="submit"]');
				var label = button ? button.textContent : '';
				if (button) {
					button.disabled = true;
					button.textContent = 'Отправляем…';
				}

				var restore = function () {
					if (button) {
						button.disabled = false;
						button.textContent = label;
					}
				};

				postLead(phone.value).then(function (result) {
					restore();
					if (result.ok && result.data && result.data.ok) {
						showMessage(form, result.data.message || 'Спасибо! Заявка принята.', false);
						form.reset();
					} else {
						showMessage(form, (result.data && result.data.message) || 'Не удалось отправить заявку. Позвоните: +7 (3812) 35-67-03.', true);
					}
				}).catch(function () {
					restore();
					showMessage(form, 'Не удалось отправить заявку. Позвоните нам: +7 (3812) 35-67-03.', true);
				});
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Модальное окно заявки (кнопки «Заказать звонок», «Получить помощь»)
	 * ---------------------------------------------------------------- */
	var modal = doc.getElementById('ambModal');
	var modalTitle = doc.getElementById('ambModalTitle');
	var modalForm = modal ? modal.querySelector('form') : null;
	var modalPhone = doc.getElementById('ambModalPhone');
	var modalSubmit = modal ? modal.querySelector('button[type="submit"]') : null;
	var lastFocused = null;

	var TITLES = {
		'popup-call': 'Заказать звонок',
		'popup-intro': 'Получить консультацию',
		'popup-change': 'Подобрать программу'
	};

	function openModal(title) {
		if (!modal) return;
		lastFocused = doc.activeElement;

		if (modalTitle) modalTitle.textContent = title || 'Получить консультацию';

		var message = modal.querySelector('.amb-form-msg');
		if (message) message.hidden = true;

		modal.hidden = false;
		body.classList.add('amb-modal-open');
		window.setTimeout(function () {
			if (modalPhone) modalPhone.focus({ preventScroll: true });
		}, 120);
	}

	function closeModal() {
		if (!modal || modal.hidden) return;
		modal.hidden = true;
		body.classList.remove('amb-modal-open');
		if (lastFocused && lastFocused.focus) lastFocused.focus({ preventScroll: true });
	}

	function wireModal() {
		if (!modal) return;

		doc.addEventListener('click', function (event) {
			var trigger = event.target.closest('[data-amb-popup], [data-path^="popup"], [data-target^="popup"], .popup-btn');
			if (!trigger) return;
			event.preventDefault();

			var title = trigger.getAttribute('data-title');
			if (!title) {
				var key = trigger.getAttribute('data-path') || trigger.getAttribute('data-target') || '';
				title = TITLES[key] || '';
			}

			openModal(title);
		});

		Array.prototype.forEach.call(modal.querySelectorAll('[data-amb-close]'), function (el) {
			el.addEventListener('click', closeModal);
		});

		doc.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				closeModal();
			}
		});

		if (modalForm) {
			modalForm.addEventListener('submit', function (event) {
				event.preventDefault();

				var phone = modalPhone ? modalPhone.value : '';
				if (digitsOf(phone).length < 10) {
					showMessage(modalForm, 'Проверьте номер телефона: нужно 11 цифр.', true);
					if (modalPhone) modalPhone.focus();
					return;
				}

				var label = modalSubmit ? modalSubmit.textContent : '';
				if (modalSubmit) {
					modalSubmit.disabled = true;
					modalSubmit.textContent = 'Отправляем…';
				}

				var restore = function () {
					if (modalSubmit) {
						modalSubmit.disabled = false;
						modalSubmit.textContent = label;
					}
				};

				postLead(phone).then(function (result) {
					restore();
					if (result.ok && result.data && result.data.ok) {
						showMessage(modalForm, result.data.message || 'Спасибо! Заявка принята.', false);
						modalForm.reset();
						window.setTimeout(closeModal, 3500);
					} else {
						showMessage(modalForm, (result.data && result.data.message) || 'Не удалось отправить. Позвоните: +7 (3812) 35-67-03.', true);
					}
				}).catch(function () {
					restore();
					showMessage(modalForm, 'Не удалось отправить. Позвоните нам: +7 (3812) 35-67-03.', true);
				});
			});
		}
	}

	/* ------------------------------------------------------------------
	 * Кнопка «Заказать звонок» в мобильной панели
	 * ---------------------------------------------------------------- */
	function wireOrderButtons() {
		var buttons = doc.querySelectorAll('[data-amb-order]');

		Array.prototype.forEach.call(buttons, function (button) {
			button.addEventListener('click', function () {
				var field = doc.querySelector('.main form input[type="tel"]');

				if (field) {
					var form = field.closest('form') || field;
					form.scrollIntoView({ behavior: 'smooth', block: 'center' });
					window.setTimeout(function () { field.focus({ preventScroll: true }); }, 400);
				} else if (modal) {
					openModal('Заказать звонок');
				}
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Слайдеры (Swiper)
	 *
	 * Разметка пришла из референса: .swiper-wrapper + .swiper-slide, но без
	 * библиотеки карточки выкладывались в один ряд и обрезались по краю.
	 * Здесь подключаем Swiper и настраиваем количество карточек по ширине экрана.
	 * ---------------------------------------------------------------- */
	function navigationFor(el) {
		var scope = el.closest('section') || el.parentElement;
		if (!scope) return null;

		var prev = scope.querySelector('.nav-btn_prev');
		var next = scope.querySelector('.nav-btn_next');
		if (!prev || !next) return null;

		return {
			prevEl: prev,
			nextEl: next,
			disabledClass: 'swiper-button-disabled'
		};
	}

	function initSliders() {
		if (!window.Swiper) return;

		var configs = [
			[
				'.doctors__slider',
				{ slidesPerView: 1, breakpoints: { 640: { slidesPerView: 2 }, 992: { slidesPerView: 3 }, 1200: { slidesPerView: 4 } } }
			],
			[
				'.reviews__inner',
				{ slidesPerView: 1, breakpoints: { 640: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } } }
			],
			[
				'.advantages__swiper',
				{ slidesPerView: 1, spaceBetween: 16, breakpoints: { 480: { slidesPerView: 2 }, 992: { slidesPerView: 4 } } }
			],
			[
				'.s-facts-block__swiper',
				{ slidesPerView: 1, breakpoints: { 640: { slidesPerView: 2 }, 992: { slidesPerView: 3 } } }
			],
			[
				'.license__inner',
				{ slidesPerView: 2, breakpoints: { 640: { slidesPerView: 3 }, 992: { slidesPerView: 4 } } }
			]
		];

		configs.forEach(function (config) {
			Array.prototype.forEach.call(doc.querySelectorAll(config[0]), function (el) {
				if (el.dataset.ambSlider === '1') return;
				if (!el.querySelector('.swiper-wrapper')) return;

				el.dataset.ambSlider = '1';
				el.classList.add('swiper');

				var options = Object.assign(
					{ spaceBetween: 20, watchOverflow: true, observer: true, observeParents: true, watchSlidesProgress: true },
					config[1]
				);

				var navigation = navigationFor(el);
				if (navigation) options.navigation = navigation;

				var pagination = el.querySelector('.swiper-pagination');
				if (pagination) options.pagination = { el: pagination, clickable: true };

				try {
					new window.Swiper(el, options);
				} catch (error) {
					// Старый браузер или нестандартная разметка — не роняем страницу.
					el.removeAttribute('data-amb-slider');
				}
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Аккордеоны «вопрос — ответ»
	 *
	 * В референсе ответ раскрывает скрипт: он вешает .active на обёртку
	 * вопроса и задаёт inline max-height блоку ответа (.faq__answer и
	 * .details__answer в CSS схлопнуты в 0). Без этого «плюсики» не
	 * реагировали на клик.
	 * ---------------------------------------------------------------- */
	function wireAccordions() {
		var groups = [
			{ trigger: '.faq__question-wrapper', answer: '.faq__answer' },
			{ trigger: '.details__question-wrapper', answer: '.details__answer' }
		];

		var opened = [];

		function recalc() {
			opened.forEach(function (pair) {
				pair[1].style.maxHeight = pair[1].scrollHeight + 32 + 'px';
			});
		}

		groups.forEach(function (group) {
			Array.prototype.forEach.call(doc.querySelectorAll(group.trigger), function (trigger) {
				var item = trigger.closest('li') || trigger.parentElement;
				var answer = item ? item.querySelector(group.answer) : null;
				if (!answer) return;

				trigger.setAttribute('role', 'button');
				trigger.setAttribute('tabindex', '0');
				trigger.setAttribute('aria-expanded', 'false');

				function toggle() {
					var isOpen = trigger.classList.toggle('active');
					trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
					answer.style.maxHeight = isOpen ? answer.scrollHeight + 32 + 'px' : '';

					var index = opened.findIndex(function (pair) { return pair[0] === trigger; });
					if (isOpen && index === -1) opened.push([trigger, answer]);
					if (!isOpen && index !== -1) opened.splice(index, 1);
				}

				trigger.addEventListener('click', toggle);
				trigger.addEventListener('keydown', function (event) {
					if (event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar') {
						event.preventDefault();
						toggle();
					}
				});
			});
		});

		window.addEventListener('resize', recalc, { passive: true });

		// «Показать все» в блоке МКБ-10
		Array.prototype.forEach.call(doc.querySelectorAll('.details__code-btn'), function (button) {
			button.addEventListener('click', function () {
				var scope = button.closest('.details') || doc;
				var cards = scope.querySelector('.details__cards');
				var isOpen = button.classList.toggle('open');
				if (cards) cards.classList.toggle('open', isOpen);
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Раскрывающийся блок «Сертификаты»
	 * ---------------------------------------------------------------- */
	function wireLicenseToggles() {
		Array.prototype.forEach.call(doc.querySelectorAll('.license__btn-view'), function (button) {
			button.addEventListener('click', function () {
				var block = button.parentElement.querySelector('.license__block-view');
				if (!block) return;

				button.classList.toggle('active');
				block.classList.toggle('active');
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Тень у прилипшей шапки
	 * ---------------------------------------------------------------- */
	var header = doc.getElementById('ambHeader');
	var ticking = false;

	function updateSticky() {
		if (!header) return;
		header.classList.toggle('is-stuck', window.scrollY > 6);
		ticking = false;
	}

	window.addEventListener('scroll', function () {
		if (ticking) return;
		ticking = true;
		window.requestAnimationFrame(updateSticky);
	}, { passive: true });

	/* ------------------------------------------------------------------
	 * Старт
	 * ---------------------------------------------------------------- */
	function init() {
		markCurrent();
		wireForms();
		wireModal();
		wireOrderButtons();
		initSliders();
		wireLicenseToggles();
		wireAccordions();
		updateSticky();
	}

	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
