document.addEventListener('DOMContentLoaded', function () {
    var menuButton = document.getElementById('menuButton');
    var mobileNav = document.getElementById('mobileNav');
    var departureFields = document.querySelectorAll('[data-location-role="departure"]');
    var destinationFields = document.querySelectorAll('[data-location-role="destination"]');
    var protectedForms = document.querySelectorAll('form');
    var bookingRouteForms = document.querySelectorAll('[data-booking-route-form]');
    var registerForms = document.querySelectorAll('[data-register-form]');

    if (menuButton && mobileNav) {
        menuButton.addEventListener('click', function () {
            mobileNav.classList.toggle('hidden');
        });
    }

    function normalizeLocation(value) {
        return value.trim().toLowerCase().replace(/\s+/g, ' ');
    }

    function syncLocationFields() {
        departureFields.forEach(function (departureField, index) {
            var destinationField = destinationFields[index];

            if (!departureField || !destinationField) {
                return;
            }

            var validatePair = function (changedField) {
                if (
                    normalizeLocation(departureField.value) !== '' &&
                    normalizeLocation(destinationField.value) !== '' &&
                    normalizeLocation(departureField.value) === normalizeLocation(destinationField.value)
                ) {
                    window.alert('Departure and destination cannot be the same location.');
                    changedField.value = '';
                    changedField.focus();
                }
            };

            departureField.addEventListener('change', function () {
                validatePair(departureField);
            });

            destinationField.addEventListener('change', function () {
                validatePair(destinationField);
            });
        });
    }

    function syncBookingRoutePreview() {
        bookingRouteForms.forEach(function (form) {
            var departureField = form.querySelector('[data-location-role="departure"]');
            var destinationField = form.querySelector('[data-location-role="destination"]');
            var departureLabel = form.closest('section').querySelector('[data-route-departure-label]');
            var destinationLabel = form.closest('section').querySelector('[data-route-destination-label]');

            if (!departureField || !destinationField || !departureLabel || !destinationLabel) {
                return;
            }

            var updatePreview = function () {
                departureLabel.textContent = departureField.value !== '' ? departureField.value : 'Choose departure';
                destinationLabel.textContent = destinationField.value !== '' ? destinationField.value : 'Choose destination';
            };

            departureField.addEventListener('input', updatePreview);
            destinationField.addEventListener('input', updatePreview);
            updatePreview();
        });
    }

    function wireTripTypeFields(form) {
        var tripTypeField = form.querySelector('[data-trip-type]');
        var returnDateWrapper = form.querySelector('[data-return-date-wrapper]');
        var returnDateField = form.querySelector('[data-return-date]');
        var returnTimeWrapper = form.querySelector('[data-return-time-wrapper]');
        var returnTimeField = form.querySelector('[data-return-time]');
        var departureDateField = form.querySelector('[data-travel-date]');

        if (!tripTypeField || !returnDateWrapper || !returnDateField || !departureDateField) {
            return;
        }

        var updateReturnDateState = function () {
            var isRoundTrip = tripTypeField.value === 'round_trip';
            var departureDate = departureDateField.value.trim();

            returnDateWrapper.classList.toggle('hidden', !isRoundTrip);
            returnDateField.required = isRoundTrip;
            returnDateField.min = departureDate !== '' ? departureDate : returnDateField.min;

            if (returnTimeWrapper) {
                returnTimeWrapper.classList.toggle('hidden', !isRoundTrip);
            }

            if (returnTimeField) {
                returnTimeField.required = isRoundTrip;
            }

            if (!isRoundTrip) {
                returnDateField.value = '';
                if (returnTimeField) {
                    returnTimeField.value = '';
                }
                return;
            }

            if (
                departureDate !== '' &&
                returnDateField.value !== '' &&
                returnDateField.value < departureDate
            ) {
                returnDateField.value = departureDate;
            }
        };

        tripTypeField.addEventListener('change', updateReturnDateState);
        departureDateField.addEventListener('input', updateReturnDateState);
        departureDateField.addEventListener('change', updateReturnDateState);

        updateReturnDateState();
    }

    function debounce(callback, delay) {
        var timeoutId;

        return function () {
            var args = arguments;
            clearTimeout(timeoutId);
            timeoutId = window.setTimeout(function () {
                callback.apply(null, args);
            }, delay);
        };
    }

    function buildUrl(baseUrl, params) {
        var url = new URL(baseUrl, window.location.origin);

        Object.keys(params).forEach(function (key) {
            if (params[key] !== '' && params[key] !== null && typeof params[key] !== 'undefined') {
                url.searchParams.set(key, params[key]);
            }
        });

        return url.toString();
    }

    function setQuoteError(form, message) {
        var errorBox = form.querySelector('[data-quote-error]');

        if (!errorBox) {
            return;
        }

        if (message === '') {
            errorBox.textContent = '';
            errorBox.classList.add('hidden');
            return;
        }

        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    }

    function updateSeatStatus(form, seats) {
        var seatStatus = form.querySelector('[data-seat-status]');
        var seatCount = form.querySelector('[data-seat-count]');
        var soldOut = !!(seats && seats.sold_out);
        var nextSeat = seats && seats.next_available_seat ? seats.next_available_seat : '';
        var availableCount = seats && typeof seats.available_count !== 'undefined' ? seats.available_count : 0;

        if (!seatStatus) {
            return;
        }

        if (soldOut) {
            seatStatus.textContent = 'Sold out';
        } else if (nextSeat !== '') {
            seatStatus.textContent = 'Next automatic seat: ' + nextSeat;
        } else {
            seatStatus.textContent = 'Waiting for live availability';
        }

        if (seatCount) {
            seatCount.textContent = availableCount > 0
                ? availableCount + ' seats open'
                : 'No seats open';
        }
    }

    function renderSeatAvailability(form, seats) {
        var seatAvailability = form.querySelector('[data-seat-availability]');
        var seatCount = form.querySelector('[data-seat-count]');
        var availableSeats = seats.available || [];

        if (!seatAvailability) {
            return;
        }

        seatAvailability.innerHTML = '';

        if (seatCount) {
            seatCount.textContent = availableSeats.length > 0
                ? availableSeats.length + ' seats open'
                : 'No seats open';
        }

        if (availableSeats.length === 0) {
            var emptyState = document.createElement('span');
            emptyState.className = 'rounded-full border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-red-600';
            emptyState.textContent = 'No available seats';
            seatAvailability.appendChild(emptyState);
            return;
        }

        availableSeats.forEach(function (seat) {
            var seatChip = document.createElement('span');
            seatChip.className = 'rounded-full bg-emerald-50 px-3 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700';
            seatChip.textContent = seat;
            seatAvailability.appendChild(seatChip);
        });
    }

    function updateQuoteSummary(form, payload) {
        var quote = payload.quote || {};
        var seats = payload.seats || { available: [], sold_out: false };
        var availableSeats = seats.available || [];
        var submitButton = form.querySelector('[data-booking-submit]');
        var distance = form.querySelector('[data-quote-distance]');
        var duration = form.querySelector('[data-quote-duration]');
        var pricePerSeat = form.querySelector('[data-quote-price-per-seat]');
        var total = form.querySelector('[data-quote-total]');
        var status = form.closest('section').querySelector('[data-quote-status]');
        var routeMeta = form.querySelector('[data-route-meta]');
        var formula = form.querySelector('[data-quote-formula]');
        var departureLabel = form.closest('section').querySelector('[data-route-departure-label]');
        var destinationLabel = form.closest('section').querySelector('[data-route-destination-label]');

        if (distance) {
            distance.textContent = quote.distance_label || 'Waiting...';
        }

        if (duration) {
            duration.textContent = quote.duration_label || 'Waiting...';
        }

        if (pricePerSeat) {
            pricePerSeat.textContent = quote.price_per_seat_label || 'Waiting...';
        }

        if (total) {
            total.textContent = quote.total_amount_label || 'Waiting...';
        }

        if (status) {
            status.textContent = quote.route_source === 'cache'
                ? 'Flight route loaded from secure cache for a faster response.'
                : 'Flight distance calculated locally from Nigeria location data.';
        }

        if (routeMeta) {
            routeMeta.textContent = 'Flight distance: ' + (quote.distance_label || 'Waiting...')
                + ' | Duration: ' + (quote.duration_label || 'Waiting...')
                + ' | Source: ' + (quote.route_source || 'calculated');
        }

        if (formula) {
            formula.textContent = quote.fare_formula || '(Distance in KM / 100) × ₦30,000';
        }

        if (departureLabel && quote.departure && quote.departure.value) {
            departureLabel.textContent = quote.departure.value;
        }

        if (destinationLabel && quote.destination && quote.destination.value) {
            destinationLabel.textContent = quote.destination.value;
        }

        renderSeatAvailability(form, seats);
        updateSeatStatus(form, seats);

        if (availableSeats.length === 0) {
            setQuoteError(form, 'All seats for this trip are already reserved. Please choose another trip.');

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.classList.add('opacity-70', 'cursor-not-allowed');
            }

            return;
        }

        setQuoteError(form, '');

        if (submitButton) {
            submitButton.disabled = false;
            submitButton.classList.remove('opacity-70', 'cursor-not-allowed');
        }
    }

    function resetQuoteSummary(form, message) {
        var submitButton = form.querySelector('[data-booking-submit]');
        var status = form.closest('section').querySelector('[data-quote-status]');
        var distance = form.querySelector('[data-quote-distance]');
        var duration = form.querySelector('[data-quote-duration]');
        var pricePerSeat = form.querySelector('[data-quote-price-per-seat]');
        var total = form.querySelector('[data-quote-total]');
        var routeMeta = form.querySelector('[data-route-meta]');
        var formula = form.querySelector('[data-quote-formula]');
        var seatAvailability = form.querySelector('[data-seat-availability]');

        if (distance) {
            distance.textContent = 'Waiting...';
        }

        if (duration) {
            duration.textContent = 'Waiting...';
        }

        if (pricePerSeat) {
            pricePerSeat.textContent = 'Waiting...';
        }

        if (total) {
            total.textContent = 'Select route';
        }

        if (status) {
            status.textContent = message || 'Pick a Nigerian departure and destination to estimate the flight distance and fare instantly.';
        }

        if (routeMeta) {
            routeMeta.textContent = 'Live fare is based on direct flight distance and updates before booking confirmation.';
        }

        if (formula) {
            formula.textContent = '(Distance in KM / 100) × ₦30,000';
        }

        if (seatAvailability) {
            seatAvailability.innerHTML = '';
            var placeholder = document.createElement('span');
            placeholder.className = 'rounded-full border border-dashed border-slate-300 px-3 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-400';
            placeholder.textContent = 'No seats loaded yet';
            seatAvailability.appendChild(placeholder);
        }

        updateSeatStatus(form, {
            available_count: 0,
            next_available_seat: null,
            sold_out: false
        });

        if (submitButton) {
            submitButton.disabled = true;
            submitButton.classList.add('opacity-70', 'cursor-not-allowed');
        }
    }

    function wireAutocomplete(form) {
        var autocompleteUrl = form.dataset.autocompleteUrl;
        var inputs = form.querySelectorAll('[data-autocomplete-input]');

        inputs.forEach(function (input) {
            var listId = input.getAttribute('list');
            var dataList = listId ? document.getElementById(listId) : null;

            if (!autocompleteUrl || !dataList) {
                return;
            }

            var requestSuggestions = debounce(function () {
                if (input.value.trim().length < 2) {
                    dataList.innerHTML = '';
                    return;
                }

                fetch(buildUrl(autocompleteUrl, { q: input.value.trim() }), {
                    headers: { Accept: 'application/json' }
                })
                    .then(function (response) { return response.json(); })
                    .then(function (payload) {
                        dataList.innerHTML = '';

                        (payload.locations || []).forEach(function (location) {
                            var option = document.createElement('option');
                            option.value = location.value || location.label || '';
                            option.label = location.label || location.value || '';
                            dataList.appendChild(option);
                        });
                    })
                    .catch(function () {
                        dataList.innerHTML = '';
                    });
            }, 250);

            input.addEventListener('input', requestSuggestions);
            input.addEventListener('focus', requestSuggestions);
        });
    }

    function wireQuoteForm(form) {
        var quoteUrl = form.dataset.quoteUrl;
        var tourId = form.dataset.tourId || '';
        var departureField = form.querySelector('[data-location-role="departure"]');
        var destinationField = form.querySelector('[data-location-role="destination"]');
        var passengersField = form.querySelector('[data-passengers]');
        var travelDateField = form.querySelector('[data-travel-date]');

        if (!quoteUrl || !departureField || !destinationField || !passengersField) {
            return;
        }

        var requestQuote = debounce(function () {
            var departure = departureField.value.trim();
            var destination = destinationField.value.trim();
            var persons = passengersField.value || '1';
            var date = travelDateField ? travelDateField.value : '';

            if (departure === '' || destination === '') {
                resetQuoteSummary(form, '');
                return;
            }

            if (normalizeLocation(departure) === normalizeLocation(destination)) {
                setQuoteError(form, 'Departure and destination must be different.');
                resetQuoteSummary(form, 'Choose two different Nigerian locations to continue.');
                return;
            }

            fetch(buildUrl(quoteUrl, {
                departure: departure,
                destination: destination,
                persons: persons,
                date: date,
                tour_id: tourId
            }), {
                headers: { Accept: 'application/json' }
            })
                .then(function (response) { return response.json(); })
                .then(function (payload) {
                    if (!payload.success) {
                        setQuoteError(form, payload.message || 'Unable to calculate this route right now.');
                        resetQuoteSummary(form, 'TripNaija could not calculate this route yet.');
                        return;
                    }

                    updateQuoteSummary(form, payload);
                })
                .catch(function () {
                    setQuoteError(form, 'Unable to calculate this route right now. Please try again.');
                    resetQuoteSummary(form, 'TripNaija could not calculate this route yet.');
                });
        }, 300);

        departureField.addEventListener('input', requestQuote);
        destinationField.addEventListener('input', requestQuote);
        passengersField.addEventListener('change', requestQuote);

        if (travelDateField) {
            travelDateField.addEventListener('change', requestQuote);
        }

        resetQuoteSummary(form, '');
        requestQuote();
    }

    function wireRegisterForm(form) {
        var passwordField = form.querySelector('[data-password-field]');
        var confirmPasswordField = form.querySelector('[data-confirm-password-field]');
        var phoneField = form.querySelector('[data-phone-field]');
        var matchMessage = form.querySelector('[data-password-match-message]');

        if (passwordField && confirmPasswordField) {
            var syncPasswords = function () {
                var hasBothValues = passwordField.value !== '' && confirmPasswordField.value !== '';
                var passwordsMatch = passwordField.value === confirmPasswordField.value;

                confirmPasswordField.setCustomValidity(hasBothValues && !passwordsMatch ? 'Passwords do not match.' : '');

                if (!matchMessage) {
                    return;
                }

                if (!hasBothValues) {
                    matchMessage.textContent = 'Passwords must match before account creation.';
                    matchMessage.className = 'mt-4 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600';
                    return;
                }

                if (passwordsMatch) {
                    matchMessage.textContent = 'Passwords match and are ready for submission.';
                    matchMessage.className = 'mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700';
                    return;
                }

                matchMessage.textContent = 'Passwords do not match yet.';
                matchMessage.className = 'mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700';
            };

            passwordField.addEventListener('input', syncPasswords);
            confirmPasswordField.addEventListener('input', syncPasswords);
            syncPasswords();
        }

        if (phoneField) {
            phoneField.addEventListener('input', function () {
                var normalized = phoneField.value.replace(/[\s()-]/g, '');
                var valid = /^\+?[0-9]{8,15}$/.test(normalized);
                phoneField.setCustomValidity(valid ? '' : 'Please enter a valid phone number.');
            });
        }
    }

    protectedForms.forEach(function (form) {
        form.addEventListener('submit', function () {
            var submitButtons = form.querySelectorAll('button[type="submit"]');

            submitButtons.forEach(function (button) {
                button.disabled = true;
                button.classList.add('opacity-70', 'cursor-not-allowed');
            });
        });
    });

    syncLocationFields();
    syncBookingRoutePreview();

    bookingRouteForms.forEach(function (form) {
        wireAutocomplete(form);
        wireTripTypeFields(form);
        wireQuoteForm(form);
    });

    registerForms.forEach(function (form) {
        wireRegisterForm(form);
    });
});
