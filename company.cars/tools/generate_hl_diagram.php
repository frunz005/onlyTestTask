<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Application;

Loader::includeModule('highloadblock');

$responseText = '';
$imagePath = $_SERVER["DOCUMENT_ROOT"] . '/upload/hl_blocks_structure.png';
$imageUrl = '/upload/hl_blocks_structure.png';

// Получим все HL-блоки
$hlBlocks = [];
$res = HL\HighloadBlockTable::getList(['select' => ['ID', 'NAME', 'TABLE_NAME']]);
while ($hl = $res->fetch()) {
    $hlBlocks[] = $hl;
}

// Создаём изображение
$width = 800;
$height = 100 + count($hlBlocks) * 80;

$im = imagecreatetruecolor($width, $height);
$white = imagecolorallocate($im, 255, 255, 255);
$black = imagecolorallocate($im, 0, 0, 0);
$gray  = imagecolorallocate($im, 240, 240, 240);

imagefilledrectangle($im, 0, 0, $width, $height, $white);

$font = __DIR__ . '/ARIAL.TTF'; // Обязательно нужен .ttf-шрифт, положи его рядом!
if (!file_exists($font)) {
    $responseText = "❌ Не найден файл шрифта: ARIAL.TTF";
} else {
    $y = 50;
    foreach ($hlBlocks as $hl) {
        $blockText = "HL: {$hl['NAME']} ({$hl['TABLE_NAME']})";
        imagefilledrectangle($im, 50, $y, $width - 50, $y + 50, $gray);
        imagerectangle($im, 50, $y, $width - 50, $y + 50, $black);
        imagettftext($im, 14, 0, 60, $y + 30, $black, $font, $blockText);
        $y += 80;
    }

    imagepng($im, $imagePath);
    imagedestroy($im);
    $responseText = "✅ Диаграмма сгенерирована. <a href='{$imageUrl}' target='_blank'>Открыть</a>";
}

?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Генерация диаграммы HL-блоков</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px;">
<h2>Генерация диаграммы HL-блоков</h2>
<p><?= $responseText ?></p>
</body>
</html>
