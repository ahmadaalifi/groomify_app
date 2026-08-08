document.documentElement.classList.add('js');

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
    const slotGrid = document.querySelector('.slot-grid');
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
    const minDate = shouldUseBrowserDate ? new Date(browserDate) : new Date(serverMinDate);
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
    const availability = (() => {
        try {
            return JSON.parse(calendar.dataset.availability ?? '{"busy":[]}');
        } catch (_error) {
            return { busy: [] };
        }
    })();
    let busyReservations = Array.isArray(availability.busy) ? availability.busy : [];
    const selectedBarberId = Number(calendar.dataset.selectedBarberId ?? 0);
    const selectedServiceDuration = Number(calendar.dataset.selectedServiceDuration ?? 0) || 60;

    const state = {
        month: shouldUseBrowserDate && serverSelectedDate.getTime() === serverMinDate.getTime()
            ? browserDate.getMonth()
            : Number(calendar.dataset.month),
        year: shouldUseBrowserDate && serverSelectedDate.getTime() === serverMinDate.getTime()
            ? browserDate.getFullYear()
            : Number(calendar.dataset.year),
        selectedDay: shouldUseBrowserDate && serverSelectedDate.getTime() === serverMinDate.getTime()
            ? browserDate.getDate()
            : Number(calendar.dataset.selectedDay),
        selectedTime: slotButtons.find((button) => button.classList.contains('is-selected'))?.dataset.slot ?? '',
    };

    const selectedDateValue = () => new Date(state.year, state.month, state.selectedDay);
    const isBeforeMinDate = (date) => {
        const candidate = new Date(date.getFullYear(), date.getMonth(), date.getDate());
        candidate.setHours(0, 0, 0, 0);

        return candidate < minDate;
    };
    const syncSelectedDayWithMinDate = () => {
        if (!Number.isFinite(state.selectedDay)) {
            state.year = minDate.getFullYear();
            state.month = minDate.getMonth();
            state.selectedDay = minDate.getDate();
            return;
        }

        if (isBeforeMinDate(selectedDateValue())) {
            state.year = minDate.getFullYear();
            state.month = minDate.getMonth();
            state.selectedDay = minDate.getDate();
        }
    };

    syncSelectedDayWithMinDate();

    const operationalWindow = () => {
        const selectedDate = selectedDateValue();
        const dayType = selectedDate.getDay() === 0 ? 'sunday' : 'other';

        return operatingHours[dayType] ?? { start: 10, last_booking: 20 };
    };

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

    const selectedDateKey = () => {
        const selectedDate = selectedDateValue();

        return [
            selectedDate.getFullYear(),
            String(selectedDate.getMonth() + 1).padStart(2, '0'),
            String(selectedDate.getDate()).padStart(2, '0'),
        ].join('-');
    };

    const isSlotBusy = (slot) => {
        if (!selectedBarberId) {
            return false;
        }

        const start = minutesFromValue(slot);
        const end = start + selectedServiceDuration;

        return busyReservations.some((reservation) => (
            Number(reservation.barberId) === selectedBarberId
            && reservation.date === selectedDateKey()
            && minutesFromValue(reservation.start) < end
            && minutesFromValue(reservation.end) > start
        ));
    };

    const renderSlotButtons = () => {
        if (!slotGrid) {
            return;
        }

        const window = operationalWindow();
        const visibleSlots = allSlots.filter((slot) => {
            const hour = slotHour(slot);

            return hour >= Number(window.start ?? 10) && hour <= Number(window.last_booking ?? 20);
        });
        const formattedVisibleSlots = visibleSlots.map((slot) => formatSlotValue(slot));

        if (state.selectedTime && !formattedVisibleSlots.includes(state.selectedTime)) {
            state.selectedTime = '';
        }

        slotGrid.innerHTML = '';

        formattedVisibleSlots.forEach((slot) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.slot = slot;
            button.className = 'slot-pill';
            button.textContent = slot;

            if (state.selectedTime && state.selectedTime === slot) {
                button.classList.add('is-selected');
            }

            button.addEventListener('click', () => {
                if (button.disabled || button.classList.contains('is-disabled')) {
                    return;
                }

                slotButtons.forEach((item) => item.classList.remove('is-selected'));
                button.classList.add('is-selected');
                state.selectedTime = button.dataset.slot ?? state.selectedTime;
                renderSummary();
            });

            slotGrid.appendChild(button);
        });

        slotButtons = Array.from(slotGrid.querySelectorAll('[data-slot]'));
    };

    const syncSlotAvailability = () => {
        const selectedDate = selectedDateValue();
        const now = new Date();

        slotButtons.forEach((button) => {
            const slot = button.dataset.slot ?? '';
            const [hours, minutes] = slot.split(':').map(Number);
            const slotDateTime = new Date(
                selectedDate.getFullYear(),
                selectedDate.getMonth(),
                selectedDate.getDate(),
                Number.isFinite(hours) ? hours : 0,
                Number.isFinite(minutes) ? minutes : 0,
                0,
                0
            );
            const isPastSlot = slotDateTime.getTime() <= now.getTime();
            const isDisabled = isPastSlot || isSlotBusy(slot);

            button.disabled = isDisabled;
            button.classList.toggle('is-disabled', isDisabled);
            button.title = isPastSlot
                ? 'Jam sudah lewat'
                : (isDisabled ? 'Jam ini sudah direservasi untuk capster yang sama' : '');

            if (isDisabled) {
                button.classList.remove('is-selected');
            }
        });

        const activeSlot = slotButtons.find((button) => button.classList.contains('is-selected') && !button.disabled && !button.hidden);
        const nextAvailableSlot = slotButtons.find((button) => !button.disabled && !button.hidden);

        if (activeSlot) {
            state.selectedTime = activeSlot.dataset.slot ?? '';
            return;
        }

        slotButtons.forEach((button) => button.classList.remove('is-selected'));

        if (nextAvailableSlot) {
            nextAvailableSlot.classList.add('is-selected');
            state.selectedTime = nextAvailableSlot.dataset.slot ?? '';
            return;
        }

        state.selectedTime = '';
    };

    const syncAvailability = async () => {
        if (!calendar.dataset.availabilityUrl) {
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
            renderSummary();
        } catch (_error) {
            // Keep current state if polling fails.
        }
    };

    const renderSummary = () => {
        syncSelectedDayWithMinDate();
        renderSlotButtons();
        syncSlotAvailability();
        const selectedDate = selectedDateValue();
        const isoDate = [
            selectedDate.getFullYear(),
            String(selectedDate.getMonth() + 1).padStart(2, '0'),
            String(selectedDate.getDate()).padStart(2, '0'),
        ].join('-');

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
            timeInput.value = state.selectedTime;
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
        syncSelectedDayWithMinDate();
        const firstDay = new Date(state.year, state.month, 1);
        const startOffset = firstDay.getDay();
        const daysInMonth = new Date(state.year, state.month + 1, 0).getDate();
        const daysInPreviousMonth = new Date(state.year, state.month, 0).getDate();
        const isAtMinMonth = state.year === minDate.getFullYear() && state.month === minDate.getMonth();

        label.textContent = formatCalendarLabel(firstDay);
        grid.innerHTML = '';
        if (prevButton) {
            prevButton.disabled = isAtMinMonth;
        }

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
                const cellDate = new Date(state.year, state.month, day);
                button.textContent = String(day);
                button.dataset.day = String(day);

                if (isBeforeMinDate(cellDate)) {
                    button.classList.add('is-muted');
                    button.disabled = true;
                } else if (day === state.selectedDay) {
                    button.classList.add('is-selected');
                }

                if (!button.disabled) {
                    button.addEventListener('click', () => {
                        state.selectedDay = day;
                        renderCalendar();
                        renderSummary();
                    });
                }
            }

            grid.appendChild(button);
        }
    };

    prevButton?.addEventListener('click', () => {
        const nextDate = new Date(state.year, state.month - 1, 1);

        if (nextDate < new Date(minDate.getFullYear(), minDate.getMonth(), 1)) {
            return;
        }

        state.month = nextDate.getMonth();
        state.year = nextDate.getFullYear();
        state.selectedDay = state.year === minDate.getFullYear() && state.month === minDate.getMonth()
            ? minDate.getDate()
            : 1;
        renderCalendar();
        renderSummary();
    });

    nextButton?.addEventListener('click', () => {
        const nextDate = new Date(state.year, state.month + 1, 1);
        state.month = nextDate.getMonth();
        state.year = nextDate.getFullYear();
        state.selectedDay = 1;
        renderCalendar();
        renderSummary();
    });

    renderCalendar();
    renderSummary();
    window.setInterval(syncAvailability, 15000);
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

const initializeProgressiveBooking = () => {
    const bookingPage = document.querySelector('[data-booking-progressive]');

    if (!bookingPage) {
        return;
    }

    const targetId = bookingPage.dataset.autoScrollTarget;

    if (!targetId) {
        return;
    }

    const target = document.getElementById(targetId);

    if (!target || target.classList.contains('is-disabled')) {
        return;
    }

    if (window.location.hash === `#${targetId}`) {
        return;
    }

    window.requestAnimationFrame(() => {
        target.scrollIntoView({ behavior: 'auto', block: 'start' });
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

const initializeReviewModals = () => {
    const modalTriggers = Array.from(document.querySelectorAll('[data-open-review-modal]'));

    if (!modalTriggers.length) {
        return;
    }

    const closeModal = (modal) => {
        if (!modal) {
            return;
        }

        modal.hidden = true;
        document.body.style.overflow = '';
    };

    const openModal = (modal) => {
        if (!modal) {
            return;
        }

        modal.hidden = false;
        document.body.style.overflow = 'hidden';
    };

    modalTriggers.forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.dataset.openReviewModal;
            openModal(document.querySelector(`[data-review-modal="${modalId}"]`));
        });
    });

    document.querySelectorAll('[data-review-modal]').forEach((modal) => {
        if (!modal.hidden) {
            document.body.style.overflow = 'hidden';
        }

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });

        modal.querySelectorAll('[data-close-review-modal]').forEach((button) => {
            button.addEventListener('click', () => closeModal(modal));
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        document.querySelectorAll('[data-review-modal]').forEach((modal) => {
            if (!modal.hidden) {
                closeModal(modal);
            }
        });
    });
};

const initializeMobileMenu = () => {
    const toggleBtn = document.querySelector('[data-menu-toggle]');
    const nav = document.querySelector('.main-nav');
    const overlay = document.querySelector('[data-menu-overlay]');

    if (!toggleBtn || !nav || !overlay) {
        return;
    }

    const toggleMenu = () => {
        const isOpen = nav.classList.toggle('is-open');
        toggleBtn.classList.toggle('is-active', isOpen);
        toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        overlay.classList.toggle('is-active', isOpen);
        document.body.style.overflow = isOpen ? 'hidden' : '';
    };

    toggleBtn.addEventListener('click', toggleMenu);
    overlay.addEventListener('click', toggleMenu);

    nav.querySelectorAll('a, button').forEach((link) => {
        link.addEventListener('click', () => {
            if (nav.classList.contains('is-open')) {
                toggleMenu();
            }
        });
    });
};

initializeCalendar();
initializeHashNavigation();
initializeProgressiveBooking();
initializeCountdownTimers();
initializeReviewModals();
initializeMobileMenu();
