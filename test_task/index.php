<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");

if ($USER->GetLogin() !== "MKMatriX") {
	die("Only under certain user access you may");
}

$APPLICATION->IncludeComponent(
	"mkmatrix:schedule",
	".default",
	[
		"CACHE_TIME" => 36000000,
		"CACHE_TYPE" => "A"
	],
	false
);


require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");
?>