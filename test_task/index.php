<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");

if ($USER->GetLogin() !== "MKMatriX") {
	die("Only under certain user access you may");
}





require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");
?>