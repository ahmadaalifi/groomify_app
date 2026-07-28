document.documentElement.classList.add('js');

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
    const minDateParts = (calendar.dataset.minDate ?? '').split('-').map(Number);
    const minDate = minDateParts.length === 3
        ? new Date(minDateParts[0], minDateParts[1] - 1, minDateParts[2])
        : new Date();
    minDate.setHours(0, 0, 0, 0);

    const state = {
        month: Number(calendar.dataset.month),
        year: Number(calendar.dataset.year),
        selectedDay: Number(calendar.dataset.selectedDay),
        selectedTime: slotButtons.find((button) => button.classList.contains('is-selected'))?.dataset.slot ?? '11:00 AM',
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

    const renderSummary = () => {
        syncSelectedDayWithMinDate();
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

initializeCalendar();
initializeHashNavigation();
initializeProgressiveBooking();
initializeCountdownTimers();
