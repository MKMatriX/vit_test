<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");

if ($USER->GetLogin() !== "MKMatriX") {
	die("Only under certain user access you may");
}
?>


<script src="https://cdn.tailwindcss.com"></script>
<style>
	@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=Roboto+Mono:wght@400;500&amp;display=swap');

	.mono { font-family: 'Segoe UI Mono', 'Roboto Mono', monospace; }
    .slot-line { font-size: 0.93rem; line-height: 1.35; }
</style>

<div class="bg-zinc-50 min-h-screen py-6">
<div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-semibold text-zinc-900">Расписание приёма</h1>
        <p class="text-zinc-500 text-sm mt-1">Можно вводить блоками или по одному приёму</p>
      </div>
      <button onclick="generatePreview()"
              class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-xl transition">
        Предпросмотр
      </button>
    </div>

    <div id="days-container" class="space-y-5"></div>

    <!-- Модалка -->
    <div id="add-modal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 px-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b">
          <h2 id="modal-day-name" class="text-lg font-semibold">Добавить приём(ы) • Понедельник</h2>
        </div>

        <div class="p-6 space-y-5">
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs text-zinc-500 mb-1">Начало</label>
              <input id="modal-start" type="time" value="09:00" class="mono w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm focus:outline-none focus:border-blue-500">
            </div>
            <div>
              <label class="block text-xs text-zinc-500 mb-1">Конец</label>
              <input id="modal-end" type="time" value="09:30" class="mono w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm focus:outline-none focus:border-blue-500">
            </div>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs text-zinc-500 mb-1">Длительность (мин) — опционально</label>
              <input id="modal-duration" type="number" placeholder="—" min="1" step="5"
                     class="w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm text-center focus:outline-none focus:border-blue-500 placeholder-zinc-400">
            </div>
            <div>
              <label class="block text-xs text-zinc-500 mb-1">Перерыв после (мин) — опционально</label>
              <input id="modal-break" type="number" placeholder="—" min="0" step="5"
                     class="w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm text-center focus:outline-none focus:border-blue-500 placeholder-zinc-400">
            </div>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs text-zinc-500 mb-1">Врач</label>
              <select id="modal-doctor" class="w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm focus:outline-none focus:border-blue-500">
                <option>Иванов И.И.</option>
                <option>Петрова А.С.</option>
                <option>Сидоров П.В.</option>
              </select>
            </div>
            <div>
              <label class="block text-xs text-zinc-500 mb-1">Кабинет</label>
              <select id="modal-cabinet" class="w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm focus:outline-none focus:border-blue-500">
                <option>101</option>
                <option>205</option>
                <option>310</option>
                <option>412</option>
              </select>
            </div>
          </div>
        </div>

        <div class="px-6 py-4 border-t flex gap-3">
          <button onclick="closeModal()" class="flex-1 py-2.5 text-sm text-zinc-600 border border-zinc-300 hover:bg-zinc-50 rounded-lg transition">
            Отмена
          </button>
          <button onclick="saveSlotOrBlock()" class="flex-1 py-2.5 text-sm bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
            Добавить
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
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

    // ─── Data ───
    let schedule = {
      "Понедельник":   { isOff: false, slots: [] },
      "Вторник":       { isOff: false, slots: [] },
      "Среда":         { isOff: true,  slots: [] },
      "Четверг":       { isOff: false, slots: [] },
      "Пятница":       { isOff: false, slots: [] },
      "Суббота":       { isOff: true,  slots: [] },
      "Воскресенье":   { isOff: true,  slots: [] }
    };

    const daysOfWeek = Object.keys(schedule);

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
                  <span class="text-zinc-600 text-sm">${s.doctor} · ${s.cabinet}</span>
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
      document.getElementById('modal-end').value = "09:30";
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
      const doctor   = document.getElementById('modal-doctor').value;
      const cabinet  = document.getElementById('modal-cabinet').value;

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
            cabinet
          });
          current += duration + brk;
        }
      } else {
        // Один приём на весь диапазон
        schedule[currentDay].slots.push({
          start: startStr,
          end:   endStr,
          doctor,
          cabinet
        });
      }

      // Сортировка
      schedule[currentDay].slots.sort((a, b) =>
        timeToMinutes(a.start) - timeToMinutes(b.start)
      );

      closeModal();
      renderDays();
    }

    function deleteSlot(day, index) {
      if (confirm('Удалить этот приём?')) {
        schedule[day].slots.splice(index, 1);
        renderDays();
      }
    }

    function generatePreview() {
      let text = 'Расписание:\n\n';
      Object.entries(schedule).forEach(([day, d]) => {
        text += `${day.padEnd(12)} `;
        if (d.isOff) {
          text += 'выходной\n';
          return;
        }
        if (d.slots.length === 0) {
          text += 'пусто\n';
          return;
        }
        d.slots.forEach(s => {
          text += `  ${s.start.padEnd(5)} – ${s.end.padEnd(5)}  ${s.doctor}  ${s.cabinet}\n`;
        });
        text += '\n';
      });
      alert(text.trim() || 'Пока ничего не запланировано');
    }

    renderDays();
  </script>
</div>

<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");
?>