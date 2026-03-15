<?
use \Bitrix\Main\ORM\Data\DataManager;
use \Bitrix\Main\ORM\Fields;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Query\Join;
use Bitrix\Iblock\Elements\ElementVddoctorsTable;
use Bitrix\Iblock\Elements\ElementVdaddressesTable;

class ScheduleTable extends DataManager
{
	public static function getTableName()
	{
		return 'schedule';
	}

	public static function getMap()
	{
		return [
			(new Fields\IntegerField('ID', []))
				->configurePrimary(true)->configureAutocomplete(true),
			(new Fields\IntegerField('UF_DOCTOR_ID'))
				->configureTitle('Ид врача'),
			(new Reference(
				'DOCTOR',
				 ElementVddoctorsTable::class,
				  Join::on('this.UF_DOCTOR_ID', 'ref.ID'))
			),
			(new Fields\IntegerField('UF_START'))
				->configureTitle('Минуты начала'),
			(new Fields\IntegerField('UF_END'))
				->configureTitle('Минуты окончания'),
			(new Fields\IntegerField('UF_DAY'))
				->configureTitle('День недели'),
			(new Fields\DatetimeField('UF_ACTIVE_TO')),
			(new Fields\DatetimeField('UF_ACTIVE_FROM')),
			(new Fields\IntegerField('UF_ADDRESS_ID'))
				->configureTitle('Ид адреса'),
			(new Reference(
				'ADDRESS',
				ElementVdaddressesTable::class,
				Join::on('this.UF_ADDRESS_ID', 'ref.ID'))
			),
		];
	}


	// вообще это не обязательно, но мой генератор сделал, а на текстовое у меня только три часа
	public static function getHighloadBlock()
	{
		return [
			"ID" => "2",
			"NAME" => "Schedule",
			"TABLE_NAME" => "schedule",
		];
	}
}