@extends('layouts.app')

@section('title', 'Бронирование фотостудии - LUNÁ')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" style="color: red;">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="container py-5">
        <div class="text-center mb-5">
            <h1 class="display-5 fw-bold text-white mb-3">Бронирование студии</h1>
            <p class="text-secondary fs-5">Выберите зал и удобное время для съемки</p>
        </div>

        <div class="mb-5">
            <h3 class="text-white mb-4 text-center">Выберите зал</h3>
            <div class="row g-4">
                @foreach($halls as $hall)
                    <div class="col-md-4 col-lg-3">
                        <div class="hall-card p-3 text-center cursor-pointer"
                             data-hall-id="{{ $hall->id }}"
                             data-price-weekday="{{ $hall->price_weekday }}"
                             data-price-weekend="{{ $hall->price_weekend }}"
                             data-hall-name="{{ $hall->name }}">
                            <div class="mb-2">
                                @if($hall->image)
                                    <img src="{{ asset('storage/' . $hall->image) }}"
                                         class="rounded-3 w-100"
                                         style="height: 140px; object-fit: cover;">
                                @else
                                    <div style="height: 140px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);" class="rounded-3"></div>
                                @endif
                            </div>
                            <h5 class="text-white mb-1">{{ $hall->name }}</h5>
                            <div class="d-flex justify-content-center gap-2 mt-2">
                                <span class="badge bg-info bg-opacity-25 text-info">Будни: {{ number_format($hall->price_weekday) }} ₽</span>
                                <span class="badge bg-warning bg-opacity-25 text-warning">Выходные: {{ number_format($hall->price_weekend) }} ₽</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="glass-card p-4">
                    <h3 class="text-white mb-4 text-center">Выберите дату и время (можно несколько часов подряд)</h3>

                    <form action="{{ route('book.store') }}" method="POST" id="bookingForm">
                        @csrf

                        <input type="hidden" name="hall_id" id="selected_hall_id">
                        <input type="hidden" name="date" id="selected_date">
                        <input type="hidden" name="start_time" id="start_time">
                        <input type="hidden" name="end_time" id="end_time">
                        <input type="hidden" name="duration" id="duration">
                        <input type="hidden" name="selected_slots" id="selected_slots_json">

                        <div id="calendar" class="mb-4"></div>

                        <div id="selectedSlotsInfo" class="alert alert-info mb-4" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Выбранные часы:</strong>
                                <button type="button" id="clearSlotsBtn" class="btn btn-sm btn-warning">Очистить все</button>
                            </div>
                            <ul id="selectedSlotsList" class="mb-2"></ul>
                            <strong>💰 Итого часов: <span id="totalHours">0</span> ч</strong>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-secondary">Дополнительное оборудование</label>
                            <small class="text-warning d-block mb-2">* Часы аренды оборудования не могут превышать длительность аренды студии</small>

                            @foreach($categories as $categoryName => $items)
                                <div class="mb-3">
                                    <span class="text-white small border-start border-info ps-2 mb-2 d-block">{{ $categoryName }}</span>

                                    <div class="row row-cols-1 row-cols-sm-2 g-2">
                                        @foreach($items as $item)
                                            <div class="col">
                                                <div class="bg-dark rounded p-3 border border-secondary h-100 d-flex flex-column justify-content-between equipment-item"
                                                     data-item-id="{{ $item->id }}"
                                                     data-price-per-hour="{{ $item->price_per_hour }}">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <span class="text-white d-block fw-semibold text-truncate" style="max-width: 180px;">{{ $item->name }}</span>
                                                            <small class="text-muted">В наличии: {{ $item->total_quantity }} шт.</small>
                                                        </div>
                                                        <span class="text-info small fw-bold">{{ number_format($item->price_per_hour, 0, '.', ' ') }} ₽/ч</span>
                                                    </div>

                                                    <div class="d-flex gap-2 mt-2">
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text bg-secondary border-secondary text-white-50">Штук</span>
                                                            <input type="number"
                                                                   name="equipment_qty[{{ $item->id }}]"
                                                                   value="{{ old("equipment_qty.{$item->id}", 0) }}"
                                                                   min="0"
                                                                   max="{{ $item->total_quantity }}"
                                                                   class="form-control bg-dark border-secondary text-white text-center equipment-qty">
                                                        </div>
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text bg-secondary border-secondary text-white-50">Часов</span>
                                                            <input type="number"
                                                                   name="equipment_hours[{{ $item->id }}]"
                                                                   value="{{ old("equipment_hours.{$item->id}", 0) }}"
                                                                   min="0"
                                                                   class="form-control bg-dark border-secondary text-white text-center equipment-hours"
                                                                   data-max-hours="">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Контактные данные -->
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label for="client_name" class="form-label text-secondary">Ваше имя</label>
                                <input type="text" class="form-control bg-dark text-white border-secondary" id="client_name" name="client_name" value="{{ optional(auth()->user())->name }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label text-secondary">Телефон</label>
                                <input type="tel" class="form-control bg-dark text-white border-secondary" id="phone" name="phone" value="{{ optional(auth()->user())->phone }}" required>
                            </div>
                        </div>

                        <!-- Итоговая стоимость -->
                        <div class="bg-dark rounded p-4 mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Стоимость аренды:</span>
                                <span class="text-white" id="rentalCost">0 ₽</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Скидка (от 4ч):</span>
                                <span class="text-white"><span id="discountPercent">0</span>% (<span id="discountAmount">0</span> ₽)</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary">Оборудование:</span>
                                <span class="text-white" id="equipmentCost">0 ₽</span>
                            </div>
                            <hr class="border-secondary">
                            <div class="d-flex justify-content-between">
                                <strong class="text-info h5 mb-0">Итого:</strong>
                                <strong class="text-info h4 mb-0" id="totalCost">0 ₽</strong>
                            </div>
                        </div>

                        <button type="submit" id="submitBtn" class="btn btn-info btn-lg w-100" disabled>
                            <i class="bi bi-calendar-check me-2"></i>
                            Забронировать выбранные часы
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let selectedHallId = null;
        let priceWeekday = 0, priceWeekend = 0;
        let selectedDate = null;
        let selectedSlots = [];
        let calendar = null;

        function selectHall(el) {
            selectedHallId = el.dataset.hallId;
            priceWeekday = parseInt(el.dataset.priceWeekday) || 0;
            priceWeekend = parseInt(el.dataset.priceWeekend) || 0;

            document.getElementById('selected_hall_id').value = selectedHallId;

            document.querySelectorAll('.hall-card').forEach(card => card.classList.remove('selected'));
            el.classList.add('selected');

            clearAllSlots();
            selectedDate = null;

            if (calendar) calendar.refetchEvents();
            calculateTotal();
        }

        document.querySelectorAll('.hall-card').forEach(card => {
            card.addEventListener('click', () => selectHall(card));
        });

        function clearAllSlots() {
            selectedSlots = [];
            updateSelectedSlotsDisplay();

            if (calendar) {
                const events = calendar.getEvents();
                events.forEach(event => {
                    if (event.extendedProps.status === 'available') {
                        event.setProp('backgroundColor', '#28a745');
                        event.setProp('title', '🟢 СВОБОДНО');
                    }
                });
            }

            document.getElementById('submitBtn').disabled = true;
            calculateTotal();
        }

        function updateSelectedSlotsDisplay() {
            const infoDiv = document.getElementById('selectedSlotsInfo');
            const listUl = document.getElementById('selectedSlotsList');
            const totalHoursSpan = document.getElementById('totalHours');

            if (selectedSlots.length === 0) {
                infoDiv.style.display = 'none';
                document.getElementById('submitBtn').disabled = true;
                return;
            }

            infoDiv.style.display = 'block';
            listUl.innerHTML = '';

            selectedSlots.sort((a, b) => a.time.localeCompare(b.time));

            selectedSlots.forEach(slot => {
                const li = document.createElement('li');
                li.className = 'd-flex justify-content-between align-items-center mb-1';
                li.innerHTML = `
                <span>🕐 ${slot.time}</span>
                <button type="button" class="btn btn-sm btn-outline-danger remove-slot" data-time="${slot.time}">✖</button>
            `;
                listUl.appendChild(li);
            });

            totalHoursSpan.innerText = selectedSlots.length;

            document.getElementById('selected_slots_json').value = JSON.stringify(selectedSlots);

            if (selectedSlots.length > 0) {
                const startTime = selectedSlots[0].time;
                const endHour = parseInt(selectedSlots[selectedSlots.length - 1].time.split(':')[0]) + 1;
                const endTimeFormatted = `${endHour.toString().padStart(2, '0')}:00`;

                document.getElementById('start_time').value = startTime;
                document.getElementById('end_time').value = endTimeFormatted;
                document.getElementById('duration').value = selectedSlots.length;
            }

            document.getElementById('submitBtn').disabled = false;

            document.querySelectorAll('.remove-slot').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const timeToRemove = this.dataset.time;
                    removeSlot(timeToRemove);
                });
            });

            validateEquipmentHours();
            calculateTotal();
        }

        function removeSlot(timeToRemove) {
            const slotIndex = selectedSlots.findIndex(s => s.time === timeToRemove);
            if (slotIndex !== -1) {

                const isFirst = slotIndex === 0;
                const isLast = slotIndex === selectedSlots.length - 1;

                if (isFirst || isLast) {
                    selectedSlots.splice(slotIndex, 1);

                    if (calendar) {
                        const events = calendar.getEvents();
                        events.forEach(event => {
                            if (event.extendedProps.status === 'available' &&
                                event.extendedProps.time === timeToRemove &&
                                event.extendedProps.date === selectedDate) {
                                event.setProp('backgroundColor', '#28a745');
                                event.setProp('title', '🟢 СВОБОДНО');
                            }
                        });
                    }

                    if (selectedSlots.length === 0) {
                        selectedDate = null;
                        document.getElementById('selected_date').value = '';
                    }

                    updateSelectedSlotsDisplay();
                    calculateTotal();
                }
            }
        }

        function validateEquipmentHours() {
            const duration = selectedSlots.length;
            if (duration === 0) return;

            document.querySelectorAll('.equipment-hours').forEach(hoursInput => {
                let hours = parseInt(hoursInput.value) || 0;
                if (hours > duration) {
                    hoursInput.value = duration;
                }
                hoursInput.max = duration;
            });
        }

        function calculateTotal() {
            if (!selectedHallId || selectedSlots.length === 0) {
                document.getElementById('rentalCost').innerHTML = '0 ₽';
                document.getElementById('equipmentCost').innerHTML = '0 ₽';
                document.getElementById('totalCost').innerHTML = '0 ₽';
                document.getElementById('discountPercent').innerHTML = '0';
                document.getElementById('discountAmount').innerHTML = '0 ₽';
                return;
            }

            const duration = selectedSlots.length;
            const date = new Date(selectedDate);
            const isWeekend = date.getDay() === 0 || date.getDay() === 6;
            let pricePerHour = isWeekend ? priceWeekend : priceWeekday;

            let rental = pricePerHour * duration;
            let discount = 0;
            let discountPercent = 0;

            if (duration >= 4) {
                discountPercent = 5;
                discount = rental * 0.05;
                rental = rental - discount;
            }

            let equipmentTotal = 0;
            document.querySelectorAll('.equipment-qty').forEach(qtyInput => {
                const quantity = parseInt(qtyInput.value) || 0;
                if (quantity === 0) return;

                const equipmentItem = qtyInput.closest('.equipment-item');
                if (!equipmentItem) return;

                const pricePerHour = parseInt(equipmentItem.dataset.pricePerHour) || 0;
                const hoursInput = equipmentItem.querySelector('.equipment-hours');
                let hours = parseInt(hoursInput.value) || 0;

                if (hours > duration) {
                    hours = duration;
                    hoursInput.value = duration;
                }

                if (hours < 1 && quantity > 0) {
                    hours = 1;
                    hoursInput.value = 1;
                }

                if (hours > 0 && quantity > 0) {
                    equipmentTotal += pricePerHour * quantity * hours;
                }
            });

            let total = rental + equipmentTotal;

            document.getElementById('rentalCost').innerHTML = Math.round(rental) + ' ₽';
            document.getElementById('discountPercent').innerHTML = discountPercent;
            document.getElementById('discountAmount').innerHTML = Math.round(discount) + ' ₽';
            document.getElementById('equipmentCost').innerHTML = Math.round(equipmentTotal) + ' ₽';
            document.getElementById('totalCost').innerHTML = Math.round(total) + ' ₽';
        }

        document.querySelectorAll('.equipment-qty, .equipment-hours').forEach(input => {
            input.addEventListener('input', calculateTotal);
            input.addEventListener('change', calculateTotal);
        });

        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            if (!calendarEl || typeof window.FullCalendar === 'undefined') return;

            calendar = new window.FullCalendar.Calendar(calendarEl, {
                plugins: [
                    window.FullCalendar.dayGridPlugin,
                    window.FullCalendar.timeGridPlugin,
                    window.FullCalendar.interactionPlugin
                ],
                initialView: 'timeGridWeek',
                locale: window.FullCalendar.ruLocale,
                firstDay: 1,
                slotMinTime: '09:00:00',
                slotMaxTime: '21:00:00',
                slotDuration: '01:00:00',
                allDaySlot: false,
                height: 'auto',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'timeGridWeek,timeGridDay'
                },
                buttonText: {
                    today: 'Сегодня',
                    week: 'Неделя',
                    day: 'День'
                },
                events: function(info, success, fail) {
                    if (!selectedHallId) return success([]);
                    const start = info.startStr.split('T')[0];
                    const end = info.endStr.split('T')[0];
                    fetch(`/api/booked-slots?hall_id=${selectedHallId}&start=${start}&end=${end}`)
                        .then(r => r.json())
                        .then(data => success(data))
                        .catch(fail);
                },
                eventClick: function(info) {
                    const props = info.event.extendedProps;
                    const eventDate = props.date;
                    const eventTime = props.time;

                    if (!selectedHallId) {
                        return;
                    }

                    if (props.status === 'booked') {
                        return;
                    }

                    const isSelected = selectedSlots.some(s => s.time === eventTime);

                    if (isSelected) {
                        const slotIndex = selectedSlots.findIndex(s => s.time === eventTime);
                        if (slotIndex !== -1) {

                            const isFirst = slotIndex === 0;
                            const isLast = slotIndex === selectedSlots.length - 1;

                            if (isFirst || isLast) {
                                selectedSlots.splice(slotIndex, 1);
                                info.event.setProp('backgroundColor', '#28a745');
                                info.event.setProp('title', '🟢 СВОБОДНО');

                                if (selectedSlots.length === 0) {
                                    selectedDate = null;
                                    document.getElementById('selected_date').value = '';
                                }

                                updateSelectedSlotsDisplay();
                                calculateTotal();
                            }
                        }
                        return;
                    }

                    if (!selectedDate || selectedDate !== eventDate) {
                        if (selectedSlots.length > 0) {
                            if (!confirm('Выбрана другая дата. Очистить выбранные часы?')) return;
                            clearAllSlots();
                        }
                        selectedDate = eventDate;
                        document.getElementById('selected_date').value = selectedDate;
                    }

                    const currentHour = parseInt(eventTime.split(':')[0]);

                    if (selectedSlots.length > 0) {
                        const firstHour = parseInt(selectedSlots[0].time.split(':')[0]);
                        const lastHour = parseInt(selectedSlots[selectedSlots.length - 1].time.split(':')[0]);

                        const isNextToFirst = (currentHour === firstHour - 1);
                        const isNextToLast = (currentHour === lastHour + 1);

                        if (!isNextToFirst && !isNextToLast) {
                            return;
                        }

                        if (isNextToFirst) {
                            selectedSlots.unshift({
                                time: eventTime,
                                start: info.event.startStr,
                                date: eventDate
                            });
                        } else {
                            selectedSlots.push({
                                time: eventTime,
                                start: info.event.startStr,
                                date: eventDate
                            });
                        }
                    } else {

                        selectedSlots.push({
                            time: eventTime,
                            start: info.event.startStr,
                            date: eventDate
                        });
                    }

                    info.event.setProp('backgroundColor', '#0dcaf0');
                    info.event.setProp('title', '✅ ВЫБРАНО');

                    updateSelectedSlotsDisplay();
                    calculateTotal();
                }
            });

            calendar.render();
            document.getElementById('clearSlotsBtn').addEventListener('click', clearAllSlots);
        });
    </script>
@endpush
