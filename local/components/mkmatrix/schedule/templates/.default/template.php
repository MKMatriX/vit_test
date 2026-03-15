<? if(!defined("B_PROLOG_INCLUDED")||B_PROLOG_INCLUDED!==true)die();
/**
 * @global CMain $APPLICATION
 * @var array $arParams
 * @var array $arResult
 * @var CBitrixComponent $component
 * @var CBitrixComponentTemplate $this
 * @var string $templateName
 * @var string $componentPath
 * @var string $templateFolder
 */

?>

<script src="https://cdn.tailwindcss.com"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=Roboto+Mono:wght@400;500&amp;display=swap');

.mono {
	font-family: 'Segoe UI Mono', 'Roboto Mono', monospace;
}

.slot-line {
	font-size: 0.93rem;
	line-height: 1.35;
}
</style>
<br/>
<br/>
<br/>
<br/>
<br/>
<br/>
<div class="bg-zinc-50 min-h-screen py-6">
	<div class="max-w-4xl mx-auto px-4 sm:px-6">
		<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
			<div>
				<h1 class="text-2xl font-semibold text-zinc-900">Расписание приёма</h1>
			</div>
		</div>

		<div
			id="days-container"
			class="space-y-5"
		></div>

		<!-- Модалка -->
		<div
			id="add-modal"
			class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 px-4"
		>
			<div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
				<div class="px-6 pt-5 pb-4 border-b">
					<h2
						id="modal-day-name"
						class="text-lg font-semibold"
					>Добавить приём(ы) • Понедельник</h2>
				</div>

				<div class="p-6 space-y-5">
					<div class="grid grid-cols-2 gap-4">
						<div>
							<label class="block text-xs text-zinc-500 mb-1">Начало</label>
							<input
								id="modal-start"
								type="time"
								value="09:00"
								class="mono w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm focus:outline-none focus:border-blue-500"
							>
						</div>
						<div>
							<label class="block text-xs text-zinc-500 mb-1">Конец</label>
							<input
								id="modal-end"
								type="time"
								value="09:30"
								class="mono w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm focus:outline-none focus:border-blue-500"
							>
						</div>
					</div>

					<div class="grid grid-cols-2 gap-4">
						<div>
							<label class="block text-xs text-zinc-500 mb-1">Длительность (мин) — опционально</label>
							<input
								id="modal-duration"
								type="number"
								placeholder="—"
								min="1"
								step="5"
								class="w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm text-center focus:outline-none focus:border-blue-500 placeholder-zinc-400"
							>
						</div>
						<div>
							<label class="block text-xs text-zinc-500 mb-1">Перерыв после (мин) — опционально</label>
							<input
								id="modal-break"
								type="number"
								placeholder="—"
								min="0"
								step="5"
								class="w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm text-center focus:outline-none focus:border-blue-500 placeholder-zinc-400"
							>
						</div>
					</div>

					<div class="grid grid-cols-2 gap-4">
						<div>
							<label class="block text-xs text-zinc-500 mb-1">Врач</label>
							<select
								id="modal-doctor"
								class="w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm focus:outline-none focus:border-blue-500"
							>
								<!-- <option value="0">Выберите врача</option> -->
								<? foreach ($arResult["DOCTORS"] as $key => $value): ?>
									<option value="<?= $value["ID"] ?>">
										<?= $value["NAME"] ?>
									</option>
								<? endforeach; ?>
							</select>
						</div>
						<div>
							<label class="block text-xs text-zinc-500 mb-1">Кабинет</label>
							<select
								id="modal-cabinet"
								class="w-full px-3 py-2.5 border border-zinc-300 rounded-lg text-sm focus:outline-none focus:border-blue-500"
							>
								<!-- <option value="0">Выберите кабинет</option> -->
								<? foreach ($arResult["ADDRESSES"] as $key => $value): ?>
									<option value="<?= $value["ID"] ?>">
										<?= $value["NAME"] ?>
									</option>
								<? endforeach; ?>
							</select>
						</div>
					</div>
				</div>

				<div class="px-6 py-4 border-t flex gap-3">
					<button
						onclick="closeModal()"
						class="flex-1 py-2.5 text-sm text-zinc-600 border border-zinc-300 hover:bg-zinc-50 rounded-lg transition"
					>
						Отмена
					</button>
					<button
						onclick="saveSlotOrBlock()"
						class="flex-1 py-2.5 text-sm bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition"
					>
						Добавить
					</button>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
	let schedule = <?= json_encode($arResult["JS_SCHEDULE"], JSON_PARTIAL_OUTPUT_ON_ERROR) ?>;
	const daysOfWeek = Object.keys(schedule);
	renderDays();
</script>