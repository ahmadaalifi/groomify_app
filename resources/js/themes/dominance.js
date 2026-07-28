document.documentElement.classList.add('js');

const formatCalendarLabel = (date) =>
    new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(date);

const formatSummaryDate = (date) =>
    new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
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
    const slotGrid = calendar.querySelector('.slot-grid');
    let slotButtons = Array.from(document.querySelectorAll('[data-slot]'));
    const dateInput = document.querySelector('input[name="date"]');
    const timeInput = document.querySelector('input[name="time"]');
    const serviceRadios = Array.from(document.querySelectorAll('[data-booking-service]'));
    const barberRadios = Array.from(document.querySelectorAll('[data-booking-barber]'));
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

    const state = {
        month: Number(calendar.dataset.month),
        year: Number(calendar.dataset.year),
        selectedDay: calendar.dataset.selectedDay ? Number(calendar.dataset.selectedDay) : null,
        selectedTime: slotButtons.find((button) => button.classList.contains('is-selected'))?.dataset.slot ?? null,
    };

    const selectedServiceDuration = () => {
        const checked = serviceRadios.find((radio) => radio.checked) ?? serviceRadios[0];

        return Number(checked?.dataset.serviceDuration ?? 60);
    };

    const selectedBarberId = () => {
        const checked = barberRadios.find((radio) => radio.checked) ?? barberRadios[0];

        return Number(checked?.value ?? 0);
    };

    const dateKey = () => {
        if (!state.selectedDay) return '';
        return [
            state.year,
            String(state.month + 1).padStart(2, '0'),
            String(state.selectedDay).padStart(2, '0'),
        ].join('-');
    };

    const selectedDateObject = () => {
        if (!state.selectedDay) return null;
        return new Date(state.year, state.month, state.selectedDay);
    };

    const operationalWindow = () => {
        const dateObj = selectedDateObject();
        if (!dateObj) return { start: 10, end: 22, last_booking: 20 };
        const day = dateObj.getDay();
        const type = day === 0 ? 'sunday' : 'other';

        return operatingHours[type] ?? { start: 10, end: 22, last_booking: 20 };
    };

    const formatHourSlot = (hour) => {
        const period = hour >= 12 ? 'PM' : 'AM';
        const displayHour = hour % 12 === 0 ? 12 : hour % 12;

        return `${String(displayHour).padStart(2, '0')}:00 ${period}`;
    };

    const slotsForSelectedDate = () => {
        const { start = 10, last_booking = 20 } = operationalWindow();
        const slots = [];

        for (let hour = Number(start); hour <= Number(last_booking); hour += 1) {
            slots.push(formatHourSlot(hour));
        }

        return slots;
    };

    const minutesFromValue = (value) => {
        if (!value) {
            return 0;
        }

        if (value.includes('AM') || value.includes('PM')) {
            const [clock, period] = value.trim().split(/\s+/);
            let [hours, minutes] = clock.split(':').map(Number);

            if (period === 'PM' && hours !== 12) {
                hours += 12;
            }

            if (period === 'AM' && hours === 12) {
                hours = 0;
            }

            return hours * 60 + minutes;
        }

        const [hours, minutes] = value.split(':').map(Number);

        return hours * 60 + minutes;
    };

    const isSlotBusy = (barberId, targetDate, slot, duration) => {
        const start = minutesFromValue(slot);
        const end = start + duration;

        return busyReservations.some((reservation) => (
            Number(reservation.barberId) === Number(barberId)
            && reservation.date === targetDate
            && minutesFromValue(reservation.start) < end
            && minutesFromValue(reservation.end) > start
        ));
    };

    const isOutsideOperationalWindow = (slot, duration) => {
        const { start = 10, end = 22 } = operationalWindow();
        const slotStart = minutesFromValue(slot);
        const slotEnd = slotStart + duration;

        return slotStart < Number(start) * 60 || slotEnd > Number(end) * 60;
    };

    const isPastSlot = (slot) => {
        const selectedDate = selectedDateObject();
        const minutes = minutesFromValue(slot);
        const slotDate = new Date(
            selectedDate.getFullYear(),
            selectedDate.getMonth(),
            selectedDate.getDate(),
            Math.floor(minutes / 60),
            minutes % 60,
        );

        return slotDate <= new Date();
    };

    const renderSummary = () => {
        if (state.selectedDay) {
            const selectedDate = new Date(state.year, state.month, state.selectedDay);
            const isoDate = [
                selectedDate.getFullYear(),
                String(selectedDate.getMonth() + 1).padStart(2, '0'),
                String(selectedDate.getDate()).padStart(2, '0'),
            ].join('-');

            if (summaryDate) {
                summaryDate.textContent = formatSummaryDate(selectedDate);
            }
            if (dateInput) {
                dateInput.value = isoDate;
            }
        } else {
            if (summaryDate) {
                summaryDate.textContent = '-';
            }
            if (dateInput) {
                dateInput.value = '';
            }
        }

        if (state.selectedTime) {
            if (summaryTime) {
                summaryTime.textContent = `${state.selectedTime} WIB`;
            }
            if (timeInput) {
                timeInput.value = state.selectedTime;
            }
        } else {
            if (summaryTime) {
                summaryTime.textContent = '-';
            }
            if (timeInput) {
                timeInput.value = '';
            }
        }
    };

    const syncBarberStatus = () => {
        if (!state.selectedTime) {
            barberRadios.forEach((radio) => {
                const card = radio.closest('.booking-capster-option');
                const status = card?.querySelector('[data-barber-status]');
                card?.classList.remove('is-busy');
                if (status) {
                    status.textContent = 'TERSEDIA DI JAM INI';
                    status.classList.remove('is-busy');
                    status.classList.add('is-available');
                }
            });
            return;
        }

        const targetDate = dateKey();
        const duration = selectedServiceDuration();

        barberRadios.forEach((radio) => {
            const card = radio.closest('.booking-capster-option');
            const status = card?.querySelector('[data-barber-status]');
            const busy = isSlotBusy(Number(radio.value), targetDate, state.selectedTime, duration);

            card?.classList.toggle('is-busy', busy);

            if (status) {
                status.textContent = busy ? 'SEDANG MELAYANI' : 'TERSEDIA DI JAM INI';
                status.classList.toggle('is-busy', busy);
                status.classList.toggle('is-available', !busy);
            }
        });
    };

    const syncSlots = () => {
        const targetDate = dateKey();
        const barberId = selectedBarberId();
        const duration = selectedServiceDuration();

        slotButtons.forEach((button) => {
            const busy = isSlotBusy(barberId, targetDate, button.dataset.slot, duration);
            const outsideHours = isOutsideOperationalWindow(button.dataset.slot, duration);
            const pastSlot = isPastSlot(button.dataset.slot);
            const disabled = busy || outsideHours || pastSlot;

            button.disabled = disabled;
            button.classList.toggle('is-disabled', disabled);
            button.setAttribute('aria-disabled', disabled ? 'true' : 'false');
            button.title = pastSlot
                ? 'Jam sudah lewat'
                : (outsideHours ? 'Melewati jam operasional' : (busy ? 'Capster sedang melayani pada jam ini' : ''));
        });

        if (state.selectedTime) {
            const selectedButton = slotButtons.find((button) => button.dataset.slot === state.selectedTime);

            if (!selectedButton || selectedButton.disabled) {
                const nextAvailable = slotButtons.find((button) => !button.disabled);

                slotButtons.forEach((button) => button.classList.remove('is-selected'));

                if (nextAvailable) {
                    nextAvailable.classList.add('is-selected');
                    state.selectedTime = nextAvailable.dataset.slot ?? state.selectedTime;
                }
            }
        }
    };

    const bindSlotButton = (button) => {
        button.addEventListener('click', () => {
            if (button.classList.contains('is-selected')) {
                button.classList.remove('is-selected');
                state.selectedTime = null;
            } else {
                slotButtons.forEach((item) => item.classList.remove('is-selected'));
                button.classList.add('is-selected');
                state.selectedTime = button.dataset.slot ?? null;
            }
            syncBarberStatus();
            renderSummary();
        });
    };

    const renderSlotButtons = () => {
        const slotGroup = calendar.querySelector('.slot-group');
        if (!state.selectedDay) {
            if (slotGroup) {
                slotGroup.style.display = 'none';
            }
            return;
        }

        if (slotGroup) {
            slotGroup.style.display = 'block';
        }

        if (!slotGrid) {
            return;
        }

        const slots = slotsForSelectedDate();
        if (state.selectedTime && !slots.includes(state.selectedTime)) {
            state.selectedTime = null;
        }
        slotGrid.innerHTML = '';

        slots.forEach((slot) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.slot = slot;
            button.className = 'slot-pill';
            button.textContent = slot;

            if (state.selectedTime && slot === state.selectedTime) {
                button.classList.add('is-selected');
            }

            bindSlotButton(button);
            slotGrid.appendChild(button);
        });

        slotButtons = Array.from(slotGrid.querySelectorAll('[data-slot]'));
    };

    const renderCalendar = () => {
        const firstDay = new Date(state.year, state.month, 1);
        const startOffset = (firstDay.getDay() + 6) % 7;
        const daysInMonth = new Date(state.year, state.month + 1, 0).getDate();
        const daysInPreviousMonth = new Date(state.year, state.month, 0).getDate();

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
                button.textContent = String(day);
                button.dataset.day = String(day);

                const cellDate = new Date(state.year, state.month, day);
                cellDate.setHours(0, 0, 0, 0);

                const today = new Date();
                today.setHours(0, 0, 0, 0);

                const isPastDate = cellDate < today;

                if (isPastDate) {
                    button.classList.add('is-muted');
                    button.disabled = true;
                } else {
                    if (day === state.selectedDay) {
                        button.classList.add('is-selected');
                    }

                    button.addEventListener('click', () => {
                        if (day === state.selectedDay) {
                            state.selectedDay = null;
                            state.selectedTime = null;
                        } else {
                            state.selectedDay = day;
                        }
                        renderCalendar();
                        renderSlotButtons();
                        syncSlots();
                        syncBarberStatus();
                        renderSummary();
                    });
                }
            }

            grid.appendChild(button);
        }
    };

    prevButton?.addEventListener('click', () => {
        const nextDate = new Date(state.year, state.month - 1, 1);
        state.month = nextDate.getMonth();
        state.year = nextDate.getFullYear();
        state.selectedDay = null;
        state.selectedTime = null;
        renderCalendar();
        renderSlotButtons();
        syncSlots();
        syncBarberStatus();
        renderSummary();
    });

    nextButton?.addEventListener('click', () => {
        const nextDate = new Date(state.year, state.month + 1, 1);
        state.month = nextDate.getMonth();
        state.year = nextDate.getFullYear();
        state.selectedDay = null;
        state.selectedTime = null;
        renderCalendar();
        renderSlotButtons();
        syncSlots();
        syncBarberStatus();
        renderSummary();
    });

    slotButtons.forEach(bindSlotButton);

    serviceRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            syncSlots();
            syncBarberStatus();
            renderSummary();
        });
    });

    barberRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            syncSlots();
            syncBarberStatus();
            renderSummary();
        });
    });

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
            syncSlots();
            syncBarberStatus();
            renderSummary();
        } catch (_error) {
            // Availability polling is best-effort; final validation still happens on submit.
        }
    };

    renderCalendar();
    renderSlotButtons();
    syncSlots();
    syncBarberStatus();
    renderSummary();
    window.setInterval(syncAvailability, 15000);
};

const initializeReservationSummary = () => {
    const form = document.querySelector('[data-reservation-form]');

    if (!form) {
        return;
    }

    const serviceRadios = Array.from(form.querySelectorAll('[data-booking-service]'));
    const barberRadios = Array.from(form.querySelectorAll('[data-booking-barber]'));
    const serviceText = form.querySelector('[data-order-service]');
    const servicePrice = form.querySelector('[data-order-service-price]');
    const orderTotal = form.querySelector('[data-order-total]');
    const barberText = form.querySelector('[data-order-barber]');
    const sections = Array.from(form.querySelectorAll('.reservation-section'));

    const updateSectionStates = () => {
        const hasService = serviceRadios.some(r => r.checked);
        const hasBarber = barberRadios.some(r => r.checked);

        if (sections[1]) {
            sections[1].classList.toggle('is-disabled', !hasService);
        }
        if (sections[2]) {
            sections[2].classList.toggle('is-disabled', !(hasService && hasBarber));
        }
    };

    const syncCards = (radios, selectedClass) => {
        radios.forEach((radio) => {
            radio.closest(selectedClass)?.classList.toggle('is-selected', radio.checked);
        });
    };

    const syncService = () => {
        const checked = serviceRadios.find((radio) => radio.checked);

        if (!checked) {
            if (serviceText) {
                serviceText.textContent = '-';
            }
            if (servicePrice) {
                servicePrice.textContent = 'IDR -';
            }
            if (orderTotal) {
                orderTotal.textContent = 'IDR -';
            }
            syncCards(serviceRadios, '.booking-service-option');
            updateSectionStates();
            return;
        }

        const price = `IDR ${checked.dataset.servicePrice ?? '-'}`;

        if (serviceText) {
            serviceText.textContent = checked.dataset.serviceName ?? '-';
        }

        if (servicePrice) {
            servicePrice.textContent = price;
        }

        if (orderTotal) {
            orderTotal.textContent = price;
        }

        syncCards(serviceRadios, '.booking-service-option');
        updateSectionStates();
    };

    const syncBarber = () => {
        const checked = barberRadios.find((radio) => radio.checked);

        if (!checked) {
            if (barberText) {
                barberText.textContent = '-';
            }
            syncCards(barberRadios, '.booking-capster-option');
            updateSectionStates();
            return;
        }

        if (barberText) {
            barberText.textContent = checked.dataset.barberName ?? '-';
        }

        syncCards(barberRadios, '.booking-capster-option');
        updateSectionStates();
    };

    serviceRadios.forEach((radio) => {
        if (radio.checked) {
            radio.dataset.wasChecked = 'true';
        }
        radio.addEventListener('click', () => {
            if (radio.dataset.wasChecked === 'true') {
                radio.checked = false;
                radio.dataset.wasChecked = 'false';
            } else {
                serviceRadios.forEach(r => r.dataset.wasChecked = 'false');
                radio.dataset.wasChecked = 'true';
            }
            syncService();
        });
    });

    barberRadios.forEach((radio) => {
        if (radio.checked) {
            radio.dataset.wasChecked = 'true';
        }
        radio.addEventListener('click', () => {
            if (radio.dataset.wasChecked === 'true') {
                radio.checked = false;
                radio.dataset.wasChecked = 'false';
            } else {
                barberRadios.forEach(r => r.dataset.wasChecked = 'false');
                radio.dataset.wasChecked = 'true';
            }
            syncBarber();
        });
    });

    syncService();
    syncBarber();
    updateSectionStates();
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

const initializeLiveStatus = () => {
    const liveRoot = document.querySelector('[data-live-status-url]');

    if (!liveRoot) {
        return;
    }

    const statusText = document.querySelector('[data-live-queue-status]');
    const waitText = document.querySelector('[data-live-queue-wait]');
    const countText = document.querySelector('[data-live-queue-count]');
    const capsterCards = Array.from(document.querySelectorAll('[data-live-capster]'));

    const syncLiveStatus = async () => {
        try {
            const response = await fetch(liveRoot.dataset.liveStatusUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();

            if (statusText && payload.queue?.status_label) {
                statusText.textContent = `● ${payload.queue.status_label}`;
            }

            if (waitText && payload.queue?.estimated_wait) {
                waitText.textContent = payload.queue.estimated_wait;
            }

            if (countText && payload.queue?.waiting_count) {
                countText.textContent = payload.queue.waiting_count;
            }

            capsterCards.forEach((card) => {
                const capster = payload.capsters?.find((item) => Number(item.id) === Number(card.dataset.liveCapster));

                if (!capster) {
                    return;
                }

                const badge = card.querySelector('[data-live-capster-label]');
                const note = card.querySelector('[data-live-capster-note]');

                card.classList.toggle('is-busy', Boolean(capster.isBusy));
                badge?.classList.toggle('is-muted', Boolean(capster.isBusy));

                if (badge) {
                    badge.textContent = capster.label;
                }

                if (note) {
                    note.textContent = capster.note;
                }
            });
        } catch (_error) {
            // Live status is progressive enhancement; the rendered data remains usable.
        }
    };

    syncLiveStatus();
    window.setInterval(syncLiveStatus, 15000);
};

const initializeReviewForms = () => {
    const starPickers = document.querySelectorAll('.star-picker');

    starPickers.forEach((picker) => {
        const labels = Array.from(picker.querySelectorAll('label'));
        const inputs = Array.from(picker.querySelectorAll('input[type="radio"]'));

        const updateStars = (checkedValue) => {
            labels.forEach((label, index) => {
                const span = label.querySelector('span');
                if (span) {
                    span.textContent = (index + 1) <= checkedValue ? '★' : '☆';
                }
            });
        };

        const checkedInput = inputs.find(input => input.checked);
        if (checkedInput) {
            updateStars(Number(checkedInput.value));
        }

        inputs.forEach((input) => {
            input.addEventListener('change', () => {
                if (input.checked) {
                    updateStars(Number(input.value));
                }
            });
        });
    });

    const tagContainers = document.querySelectorAll('.review-tags');
    tagContainers.forEach((container) => {
        const buttons = Array.from(container.querySelectorAll('button'));
        const form = container.closest('form');
        if (form) {
            buttons.forEach((button) => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    button.classList.toggle('is-selected');
                });
            });
        }
    });

    const reviewForms = document.querySelectorAll('form[action*="review"]');
    reviewForms.forEach((form) => {
        form.addEventListener('submit', () => {
            const selectedButtons = form.querySelectorAll('.review-tags button.is-selected');
            if (selectedButtons.length > 0) {
                const tags = Array.from(selectedButtons).map(btn => btn.textContent.trim()).join(', ');
                const textarea = form.querySelector('textarea[name="comment"]');
                if (textarea) {
                    const originalText = textarea.value.trim();
                    const prefix = `[Layanan disukai: ${tags}] `;
                    if (!originalText.startsWith('[Layanan disukai:')) {
                        textarea.value = prefix + originalText;
                    }
                }
            }
        });
    });
};

const initializeHistoryFilters = () => {
    const form = document.querySelector('.history-filter-form');
    if (!form) {
        return;
    }

    const barberSelect = form.querySelector('#barber-select');
    if (barberSelect) {
        barberSelect.addEventListener('change', () => {
            form.submit();
        });
    }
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

    // Auto-close menu when clicking any link/button inside main-nav
    const menuLinks = nav.querySelectorAll('a, button');
    menuLinks.forEach((link) => {
        link.addEventListener('click', () => {
            if (nav.classList.contains('is-open')) {
                toggleMenu();
            }
        });
    });
};

initializeCalendar();
initializeReservationSummary();
initializeHashNavigation();
initializeLiveStatus();
initializeReviewForms();
initializeHistoryFilters();
initializeMobileMenu();
