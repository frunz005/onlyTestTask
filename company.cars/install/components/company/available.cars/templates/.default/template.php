<?php
$flag = true;
if (!empty($arResult['CARS'])): ?>
    <?php foreach ($arResult['CARS'] as $cars):
        if ($flag && !empty($cars)) {
            $flag = false;
        }
        ?>
        <?php foreach ($cars as $car): ?>
            <div>
                <strong>Модель:</strong> <?= htmlspecialchars($car['UF_MODEL']) ?><br>
                <strong>Категория:</strong> <?= htmlspecialchars($car['CATEGORY']) ?><br>
                <strong>Водитель:</strong> <?= htmlspecialchars($car['DRIVER']) ?><br>
                <hr>
            </div>
        <?php endforeach; ?>
    <?php endforeach;?>
    <?php if ($flag): ?>
        <p>Нет доступных автомобилей на выбранное время.</p>
    <?php endif; ?>
<?php endif; ?>
