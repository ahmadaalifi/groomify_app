document.documentElement.classList.add('js');

const initializeDiscThemeSwitcher = () => {
    const storageKey = 'groomify-disc-theme';
    const themeButtons = Array.from(document.querySelectorAll('[data-disc-theme-value]'));
    const validThemes = new Set(['dominance', 'influence', 'steadiness']);

    if (!themeButtons.length) {
        return;
    }

    const applyTheme = (theme, persist = true) => {
        if (!validThemes.has(theme)) {
            return;
        }

        document.documentElement.dataset.discTheme = theme;

        themeButtons.forEach((button) => {
            const isActive = button.dataset.discThemeValue === theme;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });

        if (!persist) {
            return;
        }

        try {
            window.localStorage.setItem(storageKey, theme);
        } catch (error) {
            // Ignore localStorage failures and keep the current in-memory theme.
        }
    };

    const initialTheme = document.documentElement.dataset.discTheme;

    applyTheme(validThemes.has(initialTheme) ? initialTheme : 'dominance', false);

    themeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            applyTheme(button.dataset.discThemeValue ?? 'dominance');
        });
    });
};

const formatCalendarLabel = (date) =>
    new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(date);

const formatSummaryDate = (date) =>
    new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);

const initializeCalendar = () => {
    const calendar = document.querySelector('[data-calendar]');

    if (!calendar) {
        return;
    }

    const label = calendar.querySelector('[data-calendar-label]');
    const grid = calendar.querySelector('[data-calendar-grid]');
    const prevButton = calendar.querySelector('[data-calendar-prev]');
    const nextButton = calendar.querySelector('[data-calendar-next]');
    const summaryDate = document.querySelector('[data-summary-date]');
    const summaryTime = document.querySelector('[data-summary-time]');
    const slotButtons = Array.from(document.querySelectorAll('[data-slot]'));
    const dateInput = document.querySelector('input[name="date"]');
    const timeInput = document.querySelector('input[name="time"]');

    const state = {
        viewMonth: Number(calendar.dataset.month),
        viewYear: Number(calendar.dataset.year),
        selectedDate: new Date(`${calendar.dataset.selectedDate}T00:00:00`),
        selectedTime: slotButtons.find((button) => button.classList.contains('is-selected'))?.dataset.slot ?? '11:00 AM',
    };
    const minDate = new Date(`${calendar.dataset.minDate}T00:00:00`);

    if (state.selectedDate < minDate) {
        state.selectedDate = new Date(minDate);
    }

    const renderSummary = () => {
        const selectedDate = state.selectedDate;
        const isoDate = [
            selectedDate.getFullYear(),
            String(selectedDate.getMonth() + 1).padStart(2, '0'),
            String(selectedDate.getDate()).padStart(2, '0'),
        ].join('-');

        if (summaryDate) {
            summaryDate.textContent = formatSummaryDate(selectedDate);
        }

        if (summaryTime) {
            summaryTime.textContent = `${state.selectedTime} WIB`;
        }

        if (dateInput) {
            dateInput.value = isoDate;
        }

        if (timeInput) {
            timeInput.value = state.selectedTime;
        }
    };

    const renderCalendar = () => {
        const firstDay = new Date(state.viewYear, state.viewMonth, 1);
        const startOffset = firstDay.getDay();
        const daysInMonth = new Date(state.viewYear, state.viewMonth + 1, 0).getDate();
        const daysInPreviousMonth = new Date(state.viewYear, state.viewMonth, 0).getDate();

        label.textContent = formatCalendarLabel(firstDay);
        grid.innerHTML = '';

        for (let index = 0; index < 42; index += 1) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'calendar-cell';

            if (index < startOffset) {
                button.textContent = String(daysInPreviousMonth - startOffset + index + 1);
                button.classList.add('is-muted');
                button.disabled = true;
            } else if (index >= startOffset + daysInMonth) {
                button.textContent = String(index - startOffset - daysInMonth + 1);
                button.classList.add('is-muted');
                button.disabled = true;
            } else {
                const day = index - startOffset + 1;
                const cellDate = new Date(state.viewYear, state.viewMonth, day);
                button.textContent = String(day);
                button.dataset.day = String(day);

                const isSelectedDate =
                    day === state.selectedDate.getDate()
                    && state.viewMonth === state.selectedDate.getMonth()
                    && state.viewYear === state.selectedDate.getFullYear();
                const isPastDate = cellDate < minDate;

                if (isPastDate) {
                    button.classList.add('is-muted');
                    button.disabled = true;
                }

                if (isSelectedDate) {
                    button.classList.add('is-selected');
                }

                if (!isPastDate) {
                    button.addEventListener('click', () => {
                        state.selectedDate = new Date(state.viewYear, state.viewMonth, day);
                        renderCalendar();
                        renderSummary();
                    });
                }
            }

            grid.appendChild(button);
        }

        const isAtMinMonth =
            state.viewYear < minDate.getFullYear()
            || (state.viewYear === minDate.getFullYear() && state.viewMonth <= minDate.getMonth());

        if (prevButton) {
            prevButton.disabled = isAtMinMonth;
            prevButton.classList.toggle('is-disabled', isAtMinMonth);
        }
    };

    prevButton?.addEventListener('click', () => {
        const nextDate = new Date(state.viewYear, state.viewMonth - 1, 1);
        state.viewMonth = nextDate.getMonth();
        state.viewYear = nextDate.getFullYear();
        renderCalendar();
    });

    nextButton?.addEventListener('click', () => {
        const nextDate = new Date(state.viewYear, state.viewMonth + 1, 1);
        state.viewMonth = nextDate.getMonth();
        state.viewYear = nextDate.getFullYear();
        renderCalendar();
    });

    slotButtons.forEach((button) => {
        if (button.classList.contains('is-disabled')) {
            button.disabled = true;
            return;
        }

        button.addEventListener('click', () => {
            slotButtons.forEach((item) => item.classList.remove('is-selected'));
            button.classList.add('is-selected');
            state.selectedTime = button.dataset.slot ?? state.selectedTime;
            renderSummary();
        });
    });

    renderCalendar();
    renderSummary();
};

const initializeHashNavigation = () => {
    const navLinks = Array.from(document.querySelectorAll('[data-nav-key]'));

    if (!navLinks.length) {
        return;
    }

    const setActive = (key) => {
        navLinks.forEach((link) => {
            link.classList.toggle('is-active', link.dataset.navKey === key);
        });
    };

    const syncFromLocation = () => {
        const { pathname, hash } = window.location;
        const homePath = new URL(navLinks[0].href, window.location.origin).pathname;

        if (pathname === homePath) {
            if (hash === '#layanan') {
                setActive('layanan');
                return;
            }

            if (hash === '#capster') {
                setActive('capster');
                return;
            }

            setActive('beranda');
            return;
        }

        const activeLink = navLinks.find((link) => {
            const url = new URL(link.href, window.location.origin);
            return url.pathname === pathname && (!url.hash || url.hash === hash);
        });

        if (activeLink) {
            setActive(activeLink.dataset.navKey);
        }
    };

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            const url = new URL(link.href, window.location.origin);

            if (url.pathname === window.location.pathname && url.hash) {
                if (url.hash === '#layanan') {
                    setActive('layanan');
                } else if (url.hash === '#capster') {
                    setActive('capster');
                }
            }
        });
    });

    window.addEventListener('hashchange', syncFromLocation);
    syncFromLocation();
};

const initializeLogoutConfirmation = () => {
    document.querySelectorAll('form[data-confirm-logout], form[action$="/logout"]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const confirmed = window.confirm('Yakin ingin keluar dari akun Anda?');

            if (!confirmed) {
                event.preventDefault();
            }
        });
    });
};

const initializeFlashModal = () => {
    const modal = document.querySelector('[data-flash-modal]');

    if (!modal) {
        return;
    }

    const closeModal = () => {
        modal.remove();
    };

    modal.querySelectorAll('[data-dismiss-modal]').forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });
};

const initializeCountdownTimers = () => {
    document.querySelectorAll('[data-countdown-seconds]').forEach((node) => {
        let seconds = Number(node.dataset.countdownSeconds ?? 0);

        const render = () => {
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = seconds % 60;
            node.textContent = `${String(minutes).padStart(2, '0')}:${String(remainingSeconds).padStart(2, '0')}`;
        };

        render();

        if (seconds <= 0) {
            return;
        }

        const timer = window.setInterval(() => {
            seconds -= 1;
            render();

            if (seconds <= 0) {
                window.clearInterval(timer);
                window.setTimeout(() => window.location.reload(), 600);
            }
        }, 1000);
    });
};

const initializeBookingScroll = () => {
    const bookingPage = document.querySelector('.booking-scroll-page');

    if (!bookingPage) {
        return;
    }

    const getStickyOffset = () => {
        const topbar = document.querySelector('.topbar');
        const stepper = document.querySelector('[data-booking-stepper]');
        const topbarHeight = topbar?.getBoundingClientRect().height ?? 0;
        const stepperHeight = stepper?.getBoundingClientRect().height ?? 0;

        return topbarHeight + stepperHeight + 20;
    };

    const scrollToTarget = (target) => {
        if (!target) {
            return;
        }

        const top = window.scrollY + target.getBoundingClientRect().top - getStickyOffset();

        window.scrollTo({
            top: Math.max(0, top),
            behavior: 'smooth',
        });
    };

    document.querySelectorAll('[data-step-link]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const href = link.getAttribute('href') ?? '';

            if (!href.includes('#')) {
                return;
            }

            const hash = href.slice(href.indexOf('#'));
            const target = document.querySelector(hash);

            if (!target) {
                return;
            }

            event.preventDefault();
            history.replaceState(null, '', hash);
            scrollToTarget(target);
        });
    });

    const stepParam = new URLSearchParams(window.location.search).get('step');

    if (stepParam) {
        const target = document.querySelector(`#step-${stepParam}`);

        if (target) {
            window.requestAnimationFrame(() => {
                window.setTimeout(() => scrollToTarget(target), 80);
            });
        }
    }

    if (!window.location.hash) {
        return;
    }

    const target = document.querySelector(window.location.hash);

    if (!target) {
        return;
    }

    window.requestAnimationFrame(() => {
        window.setTimeout(() => scrollToTarget(target), 80);
    });
};

initializeCalendar();
initializeDiscThemeSwitcher();
initializeHashNavigation();
initializeLogoutConfirmation();
initializeFlashModal();
initializeCountdownTimers();
initializeBookingScroll();
