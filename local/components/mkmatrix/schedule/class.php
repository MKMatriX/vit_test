<?
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Loader;

/**
 * @global CMain $APPLICATION
 * @global CUser $USER
 */

class Schedule extends CBitrixComponent implements Controllerable, Errorable {
	/** @var ErrorCollection */
	public $errorCollection;

	/**
	 * Getting array of errors.
	 * @return Error[]
	 */
	public function getErrors() {
		return $this->errorCollection->toArray();
	}

	/**
	 * Getting once error with the necessary code.
	 * @param string $code Code of error.
	 * @return Error
	 */
	public function getErrorByCode($code) {
		return $this->errorCollection->getErrorByCode($code);
	}

	public function onPrepareComponentParams($arParams) {
		$this->errorCollection = new ErrorCollection();

		$arParams["CACHE_TIME"] = $arParams["CACHE_TIME"]? intval($arParams["CACHE_TIME"]) : 36000000;
		return $arParams;
	}


	public function executeComponent() {
		$this->arResult = [];


		// где-то тут в кеше я подключу свою модуль, но для тестового на три часа делать модуль и устанавливать его - излишне.
		include $_SERVER["DOCUMENT_ROOT"]."/test_task/this_is_in_module/schedule.php";

		// $this->arResult["SCHEDULE"] = $this->getSchedule();
		$this->arResult["JS_SCHEDULE"] = $this->schedule2JSarray($this->getSchedule());

		if ($this->StartResultCache(
			$this->arParams["CACHE_TIME"],
			$this->arResult["JS_SCHEDULE"]
			))
		{
			$this->getIblockData();

			$this->IncludeComponentTemplate();
			// $this->EndResultCache();
		}
	}

	public function getIblockData() {
		if (!CModule::IncludeModule("iblock")) {
			ShowError("Модуль iblock не установлен!");
			return;
		}

		$this->arResult["DOCTORS"] = \Bitrix\Iblock\Elements\ElementVddoctorsTable::query()
			->setSelect([
				"ID",
				"NAME",
			])
			->where("ACTIVE", true)
			->exec()->fetchAll();

		$this->arResult["ADDRESSES"] = \Bitrix\Iblock\Elements\ElementVdaddressesTable::query()
			->setSelect([
				"ID",
				"NAME",
			])
			->where("ACTIVE", true)
			->exec()->fetchAll();
	}

	public function getSchedule() {
		$items = ScheduleTable::query()
			->setSelect([
				"*",
				"DOCTOR_NAME" => "DOCTOR.NAME",
				"ADDRESS_NAME" => "ADDRESS.NAME",
			])
			// ->where(\Bitrix\Main\ORM\Query\Query::filter()
			// 	->logic("or")
			// 	->where(\Bitrix\Main\ORM\Query\Query::filter()
			// 		->whereNull("UF_ACTIVE_FROM")
			// 		->whereNull("UF_ACTIVE_TO")
			// 	)
			// 	->where(\Bitrix\Main\ORM\Query\Query::filter()
			// 		->where("UF_ACTIVE_TO", ">", "now()")
			// 		->where("UF_ACTIVE_FROM", "<", "now()")
			// 	)
			// )
			->setOrder(['UF_DAY' => 'ASC', 'UF_START' => 'ASC'])
			->exec()->fetchAll();

		return $items;
	}

	public function schedule2JSarray(array $scheduleRaw) {
		$days = [
			1 => 'Понедельник',
			2 => 'Вторник',
			3 => 'Среда',
			4 => 'Четверг',
			5 => 'Пятница',
			6 => 'Суббота',
			7 => 'Воскресенье',
		];

		// Инициализация пустой структуры
		$schedule = [];
		foreach ($days as $num => $name) {
			$schedule[$name] = [
				'isOff' => true,
				'slots' => [],
			];
		}

		// Заполняем данными из базы
		foreach ($scheduleRaw as $row) {
			$dayNum = (int)$row['UF_DAY'];
			if (!isset($days[$dayNum])) {
				continue;
			}

			$dayName = $days[$dayNum];

			$schedule[$dayName]['isOff'] = false;

			$start = sprintf('%02d:%02d', floor($row['UF_START'] / 60), $row['UF_START'] % 60);
			$end   = sprintf('%02d:%02d', floor($row['UF_END']   / 60), $row['UF_END']   % 60);

			$schedule[$dayName]['slots'][] = [
				'start'   => $start,
				'end'     => $end,
				'doctorName'  => $row['DOCTOR_NAME']   ?? '—',
				'cabinetName' => $row['ADDRESS_NAME']  ?? '—',
			];
		}

		return $schedule;
	}


	/**
	 * ajax/fetch configurantion
	 * @return array
	 */
	public function configureActions(): array {
		return [
			'getSchedule' => [
				'prefilters' => [
					new Csrf(),
					new Authentication(),
				],
			],
			'saveSchedule' => [
				'prefilters' => [
					new Csrf(),
					new Authentication(),
				],
			],
		];
	}

	public function getScheduleAction() {
		return $this->schedule2JSarray($this->getSchedule());
	}


	public function saveScheduleAction($schedule) {
		include $_SERVER["DOCUMENT_ROOT"]."/test_task/this_is_in_module/schedule.php";
		$result = [];

		$schedule = json_decode($schedule, true);

		if (empty($schedule)) {
			throw new Exception("Нет данных расписания", 1);
		}

		$dayMap = [
			'Понедельник'   => 1,
			'Вторник'       => 2,
			'Среда'         => 3,
			'Четверг'       => 4,
			'Пятница'       => 5,
			'Суббота'       => 6,
			'Воскресенье'   => 7,
		];

		// ох уж эти аишки с их правильным кодингом)
		$conn = \Bitrix\Main\Application::getConnection();
		$conn->startTransaction();

		try {
			$col = ScheduleTable::query()
				->setSelect(["*"])
				->setOrder(['UF_DAY' => 'ASC', 'UF_START' => 'ASC'])
				->exec()->fetchCollection();


			$scheduleByDays = [];
			foreach ($col as $item) {
				$scheduleByDays[$item["UF_DAY"]][] = $item;
			}

			foreach ($schedule as $dayName => $dayData) {
				$dayNum = $dayMap[$dayName] ?? null;
				if ($dayNum === null) {
					continue;
				}

				if ($dayData['isOff'] || empty($dayData['slots'])) {
					foreach ($scheduleByDays[$dayNum] as $item) {
						$item->delete();
					}
					continue;
				}

				$dayDataSave = [];
				foreach ($dayData['slots'] as $slot) {
					$startMin = $this->timeToMinutes($slot['start']);
					$endMin   = $this->timeToMinutes($slot['end']);

					if ($startMin >= $endMin || $startMin < 0 || $endMin > 1440) {
						throw new Exception("Некорректное время для дня $dayName: {$slot['start']}–{$slot['end']}");
					}


					unset($obj);
					$obj = null;


					foreach ($scheduleByDays[$dayNum] as $item) {
						// $checkDay = $item["DAY"] == $dayNum;
						$checkStart = $item["UF_START"] == $startMin;
						$checkEnd = $item["UF_END"] == $endMin;
						if ($checkStart && $checkEnd) {
							$obj = $item;
						}
					}

					if (is_null($obj)) {
						$obj = ScheduleTable::createObject();
						$col[] = $obj;
					}

					$obj["UF_DAY"] = $dayNum;
					$obj["UF_START"] = $startMin;
					$obj["UF_END"] = $endMin;

					$obj['UF_DOCTOR_ID'] = $slot["doctor"] ?? null;
					$obj['UF_ADDRESS_ID'] = $slot["cabinet"] ?? null;

					// $obj['UF_ACTIVE_FROM'] = null;
					// $obj['UF_ACTIVE_TO'] = null;


					$dayDataSave[] = $obj;
				}

				if (is_array($dayDataSave)) {
					foreach ($scheduleByDays[$dayNum] as $item) {
						if (!in_array($item, $dayDataSave)) {
							$item->delete();
						}
					}
				} else {
					foreach ($scheduleByDays[$dayNum] as $item) {
						$item->delete();
					}
				}
			}

			$addResult = $col->save();

			if (!$addResult->isSuccess()) {
				throw new Exception(implode('; ', $addResult->getErrorMessages()));
			}

			$conn->commitTransaction();
			return [
				'status' => 'success',
				'message' => 'Расписание сохранено'
			];
		} catch (\Exception $e) {
			$conn->rollbackTransaction();
			throw new Exception(new Error($e->getMessage()), 1);
		}
	}

	private function timeToMinutes(string $time) {
		if (!preg_match('/^(\d{1,2}):(\d{2})$/', $time, $m)) {
			throw new \Exception("Неверный формат времени: $time");
		}
		$h = (int)$m[1];
		$m = (int)$m[2];
		return $h * 60 + $m;
	}

}