// ─── Helpers ───
function timeToMinutes(t) {
	if (!t) return 0;
	const [h, m] = t.split(':').map(Number);
	return h * 60 + m;
}

function minutesToTime(m) {
	const h = Math.floor(m / 60).toString().padStart(2, '0');
	const min = (m % 60).toString().padStart(2, '0');
	return `${h}:${min}`;
}



function renderDays() {
	const container = document.getElementById('days-container');
	container.innerHTML = '';

	daysOfWeek.forEach(day => {
		const d = schedule[day];

		let slotsHTML = d.slots.length === 0
			? `<div class="text-center py-6 text-zinc-400 text-sm italic">Нет приёмов</div>`
			: d.slots.map((s, idx) => `
					<div class="group flex items-center justify-between px-4 py-2.5 bg-zinc-50/70 hover:bg-zinc-100 border border-zinc-200 rounded-lg transition">
						<div class="flex items-baseline gap-4">
							<span class="mono font-medium text-base">${s.start} – ${s.end}</span>
							<span class="text-zinc-600 text-sm">${s.doctorName} · ${s.cabinetName}</span>
						</div>
						<button onclick="deleteSlot('${day}', ${idx})"
										class="opacity-0 group-hover:opacity-100 text-red-500 hover:text-red-700 transition text-xl leading-none">
							×
						</button>
					</div>
				`).join('');

		const card = document.createElement('div');
		card.className = `bg-white rounded-xl border border-zinc-200 shadow-sm overflow-hidden`;
		card.innerHTML = `
			<div class="px-5 py-3.5 flex items-center justify-between bg-zinc-50/70 border-b">
				<div class="flex items-center gap-3">
					<div class="w-8 h-8 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center font-semibold">${day.slice(0,2)}</div>
					<div class="font-medium">${day}</div>
				</div>
				<label class="flex items-center gap-2 cursor-pointer">
					<input type="checkbox" ${d.isOff ? 'checked' : ''}
									onchange="toggleDayOff('${day}', this.checked)"
									class="w-4 h-4 accent-blue-600 rounded">
					<span class="text-sm text-zinc-600">Выходной</span>
				</label>
			</div>

			<div class="p-5">
				<div class="flex items-center justify-between mb-4">
					<div class="text-sm font-medium text-zinc-700">Приёмы</div>
					${!d.isOff ? `
					<button onclick="openAddModal('${day}')"
									class="text-blue-600 hover:text-blue-700 text-sm font-medium flex items-center gap-1.5">
						<span class="text-xl leading-none">+</span>
						<span>Добавить</span>
					</button>` : ''}
				</div>

				${d.isOff
					? `<div class="bg-amber-50/60 text-amber-800 text-sm py-6 px-5 rounded-lg text-center">Выходной день</div>`
					: `<div class="space-y-3">${slotsHTML}</div>`
				}
			</div>
		`;
		container.appendChild(card);
	});
}

// ─── Actions ───
let currentDay = '';

function toggleDayOff(day, isOff) {
	schedule[day].isOff = isOff;
	renderDays();
}

function openAddModal(day) {
	currentDay = day;
	document.getElementById('modal-day-name').textContent = `Добавить приём(ы) • ${day}`;
	document.getElementById('add-modal').classList.remove('hidden');

	// Сброс полей
	document.getElementById('modal-start').value = "09:00";
	document.getElementById('modal-end').value = "19:00";
	document.getElementById('modal-duration').value = "";
	document.getElementById('modal-break').value = "";
}

function closeModal() {
	document.getElementById('add-modal').classList.add('hidden');
}

function saveSlotOrBlock() {
	const startStr = document.getElementById('modal-start').value;
	const endStr   = document.getElementById('modal-end').value;
	let duration   = parseInt(document.getElementById('modal-duration').value) || 0;
	let brk        = parseInt(document.getElementById('modal-break').value)   || 0;

	const doctorSelect = document.getElementById('modal-doctor');
	let doctor   = doctorSelect.value;
	let doctorName = doctorSelect.options[doctorSelect.selectedIndex].text;

	const addressSelect = document.getElementById('modal-cabinet');
	let cabinet  = addressSelect.value;
	let cabinetName = addressSelect.options[addressSelect.selectedIndex].text;




	if (!startStr || !endStr) {
		alert('Укажите начало и конец');
		return;
	}

	const startMin = timeToMinutes(startStr);
	const endMin   = timeToMinutes(endStr);

	if (duration > 0) {
		// Генерация серии приёмов
		let current = startMin;
		while (current + duration <= endMin) {
			schedule[currentDay].slots.push({
				start: minutesToTime(current),
				end:   minutesToTime(current + duration),
				doctor,
				doctorName,
				cabinet,
				cabinetName
			});
			current += duration + brk;
		}
	} else {
		// Один приём на весь диапазон
		schedule[currentDay].slots.push({
			start: startStr,
			end:   endStr,
			doctor,
			doctorName,
			cabinet,
			cabinetName
		});
	}

	// Сортировка
	schedule[currentDay].slots.sort((a, b) =>
		timeToMinutes(a.start) - timeToMinutes(b.start)
	);

	closeModal();
	saveSchedule();
	renderDays();
}

function deleteSlot(day, index) {
	if (confirm('Удалить этот приём?')) {
		schedule[day].slots.splice(index, 1);
		saveSchedule();
		renderDays();
	}
}

async function saveSchedule() {
	const body = new FormData();
	body.append('sessid', BX.bitrix_sessid())
	body.append('schedule', JSON.stringify(schedule))

	try {
		const response = await fetch(
			'/bitrix/services/main/ajax.php' +
			'?mode=class' +
			'&c=mkmatrix:schedule' +
			'&action=saveSchedule',
			{
				method: 'POST',
				body
			}
		);

		const res = await response.json();

		if (res.status === 'error') {
			console.error('Ошибка сохранения:', res);
			// alert('Ошибка: ' + (res.errors?.join('\n') || 'Неизвестная ошибка'));
			return;
		}

		console.log('Сохранено успешно', res);
		// alert('Расписание сохранено');
	} catch (err) {
		console.error('Fetch error:', err);
		// alert('Ошибка соединения');
	}
}