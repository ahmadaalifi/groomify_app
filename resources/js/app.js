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

const parseIsoDate = (value) => {
    const parts = (value ?? '').split('-').map(Number);

    return parts.length === 3 && parts.every(Number.isFinite)
        ? new Date(parts[0], parts[1] - 1, parts[2])
        : null;
};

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
    let slotButtons = Array.from(document.querySelectorAll('[data-slot]'));
    const dateInput = document.querySelector('input[name="date"]');
    const timeInput = document.querySelector('input[name="time"]');
    const clientDateInput = document.querySelector('[data-client-date]');
    const browserDate = new Date();
    browserDate.setHours(0, 0, 0, 0);
    const serverMinDate = parseIsoDate(calendar.dataset.minDate) ?? new Date(browserDate);
    serverMinDate.setHours(0, 0, 0, 0);
    const serverSelectedDate = parseIsoDate(calendar.dataset.selectedDate) ?? new Date(serverMinDate);
    serverSelectedDate.setHours(0, 0, 0, 0);
    const serverBrowserDrift = serverMinDate.getTime() - browserDate.getTime();
    const shouldUseBrowserDate = serverBrowserDrift > 0 && serverBrowserDrift <= 36 * 60 * 60 * 1000;
    const availability = (() => {
        try {
            return JSON.parse(calendar.dataset.availability ?? '{"busy":[]}');
        } catch (_error) {
            return { busy: [] };
        }
    })();
    let busyReservations = Array.isArray(availability.busy) ? availability.busy : [];
    const operatingHours = (() => {
        try {
            return JSON.parse(calendar.dataset.operatingHours ?? '{}');
        } catch (_error) {
            return {};
        }
    })();
    const allSlots = (() => {
        try {
            return JSON.parse(calendar.dataset.allSlots ?? '[]');
        } catch (_error) {
            return [];
        }
    })();
    const hasLiveAvailability = calendar.dataset.availability !== undefined;
    const selectedBarberId = Number(calendar.dataset.selectedBarberId ?? 0);
    const selectedServiceDuration = Number(calendar.dataset.selectedServiceDuration ?? 0) || 60;

    const state = {
        viewMonth: Number(calendar.dataset.month),
        viewYear: Number(calendar.dataset.year),
        selectedDate: shouldUseBrowserDate && serverSelectedDate.getTime() === serverMinDate.getTime()
            ? new Date(browserDate)
            : (parseIsoDate(calendar.dataset.selectedDate) ?? new Date(browserDate)),
        selectedTime: slotButtons.find((button) => button.classList.contains('is-selected'))?.dataset.slot ?? (hasLiveAvailability ? null : '11:00'),
    };
    const minDate = shouldUseBrowserDate ? new Date(browserDate) : new Date(serverMinDate);

    if (state.selectedDate < minDate) {
        state.selectedDate = new Date(minDate);
    }

    const selectedDateIso = () => [
        state.selectedDate.getFullYear(),
        String(state.selectedDate.getMonth() + 1).padStart(2, '0'),
        String(state.selectedDate.getDate()).padStart(2, '0'),
    ].join('-');

    const formatSlotValue = (slot) => {
        const slotString = String(slot ?? '');

        return slotString.includes(':')
            ? slotString
            : `${slotString.padStart(2, '0')}:00`;
    };

    const slotHour = (slot) => Number(formatSlotValue(slot).split(':')[0] ?? 0);

    const minutesFromValue = (value) => {
        const [hours, minutes] = formatSlotValue(value).split(':').map(Number);

        return hours * 60 + minutes;
    };

    const slotsForSelectedDate = () => {
        if (!hasLiveAvailability) {
            return slotButtons.map((button) => button.dataset.slot ?? '').filter(Boolean);
        }

        const dayType = state.selectedDate.getDay() === 0 ? 'sunday' : 'other';
        const window = operatingHours[dayType] ?? { start: 10, last_booking: 20 };

        return allSlots
            .map((slot) => formatSlotValue(slot))
            .filter((slot) => {
                const hour = slotHour(slot);

                return hour >= Number(window.start ?? 10)
                    && hour <= Number(window.last_booking ?? 20);
            });
    };

    const isSlotBusy = (slot) => {
        if (!hasLiveAvailability || !selectedBarberId) {
            return false;
        }

        const targetDate = selectedDateIso();
        const start = minutesFromValue(slot);
        const end = start + selectedServiceDuration;

        return busyReservations.some((reservation) => (
            Number(reservation.barberId) === selectedBarberId
            && reservation.date === targetDate
            && minutesFromValue(reservation.start) < end
            && minutesFromValue(reservation.end) > start
        ));
    };

    const isPastSlot = (slot) => {
        const minutes = minutesFromValue(slot);
        const slotDate = new Date(
            state.selectedDate.getFullYear(),
            state.selectedDate.getMonth(),
            state.selectedDate.getDate(),
            Math.floor(minutes / 60),
            minutes % 60,
            0,
            0,
        );

        return slotDate <= new Date();
    };

    const bindSlotButton = (button) => {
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
    };

    const renderSlotButtons = () => {
        if (!hasLiveAvailability) {
            return;
        }

        const slotGrid = document.querySelector('[data-slot-picker] .slot-grid');

        if (!slotGrid) {
            return;
        }

        const visibleSlots = slotsForSelectedDate();

        if (state.selectedTime && !visibleSlots.includes(state.selectedTime)) {
            state.selectedTime = null;
        }

        slotGrid.innerHTML = '';

        visibleSlots.forEach((slot) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.slot = slot;
            button.className = 'slot-pill';
            button.textContent = slot;

            if (state.selectedTime && state.selectedTime === slot) {
                button.classList.add('is-selected');
            }

            slotGrid.appendChild(button);
        });

        slotButtons = Array.from(slotGrid.querySelectorAll('[data-slot]'));
    };

    const syncSlots = () => {
        if (!hasLiveAvailability) {
            return;
        }

        slotButtons.forEach((button) => {
            const disabled = isPastSlot(button.dataset.slot) || isSlotBusy(button.dataset.slot);

            button.disabled = disabled;
            button.classList.toggle('is-disabled', disabled);
            button.classList.remove('is-selected');
            button.title = disabled
                ? (isPastSlot(button.dataset.slot) ? 'Jam sudah lewat' : 'Jam ini sudah direservasi untuk capster yang sama')
                : '';
        });

        const firstAvailable = slotButtons.find((button) => !button.disabled) ?? null;
        const activeButton = state.selectedTime
            ? slotButtons.find((button) => button.dataset.slot === state.selectedTime && !button.disabled) ?? null
            : null;
        const nextSelectedButton = activeButton ?? firstAvailable;

        state.selectedTime = nextSelectedButton?.dataset.slot ?? null;

        if (nextSelectedButton) {
            nextSelectedButton.classList.add('is-selected');
        }

        slotButtons.forEach(bindSlotButton);
    };

    const syncAvailability = async () => {
        if (!hasLiveAvailability || !calendar.dataset.availabilityUrl) {
            return;
        }

        try {
            const response = await fetch(calendar.dataset.availabilityUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            busyReservations = Array.isArray(payload.busy) ? payload.busy : [];
            renderSlotButtons();
            syncSlots();
            renderSummary();
        } catch (_error) {
            // Keep existing slot state when polling fails.
        }
    };

    const renderSummary = () => {
        const selectedDate = state.selectedDate;
        const isoDate = selectedDateIso();

        if (summaryDate) {
            summaryDate.textContent = formatSummaryDate(selectedDate);
        }

        if (summaryTime) {
            summaryTime.textContent = state.selectedTime ? `${state.selectedTime} WIB` : 'Belum dipilih';
        }

        if (dateInput) {
            dateInput.value = isoDate;
        }

        if (timeInput) {
            timeInput.value = state.selectedTime ?? '';
        }

        if (clientDateInput) {
            clientDateInput.value = [
                browserDate.getFullYear(),
                String(browserDate.getMonth() + 1).padStart(2, '0'),
                String(browserDate.getDate()).padStart(2, '0'),
            ].join('-');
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
                        renderSlotButtons();
                        syncSlots();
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
        renderSlotButtons();
        syncSlots();
    });

    nextButton?.addEventListener('click', () => {
        const nextDate = new Date(state.viewYear, state.viewMonth + 1, 1);
        state.viewMonth = nextDate.getMonth();
        state.viewYear = nextDate.getFullYear();
        renderCalendar();
        renderSlotButtons();
        syncSlots();
    });

    slotButtons.forEach(bindSlotButton);

    renderCalendar();
    renderSlotButtons();
    syncSlots();
    renderSummary();

    if (hasLiveAvailability) {
        window.setInterval(syncAvailability, 15000);
    }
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
