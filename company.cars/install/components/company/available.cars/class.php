<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\SystemException;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

class AvailableCarsComponent extends CBitrixComponent
{
    public function executeComponent()
    {
        if (!Loader::includeModule('highloadblock')) {
            ShowError('Модуль highloadblock не подключен');
            return;
        }

        $start = strtotime($_GET['start']) ?? null;
        $end = strtotime($_GET['end']) ?? null;

        if (!$start || !$end) {
            ShowError("Укажите параметры start и end в формате YYYY-MM-DD HH:MI:SS");
            return;
        }

        try {
            $startDate = ConvertTimeStamp($start, "FULL");
            $endDate = ConvertTimeStamp($end, "FULL");

        } catch (\Exception $e) {
            ShowError("Неверный формат даты: " . $e->getMessage());
            return;
        }

        global $USER;
        if (!$USER->IsAuthorized()) {
            ShowError("Пользователь не авторизован");
            return;
        }

        $userId = $USER->GetID();
        $employee = $this->getEmployeeByUserId($userId);
        if (!$employee) {
            ShowError("Не найден сотрудник, связанный с пользователем");
            return;
        }

        $allowedCategories = $employee['UF_ALLOWED_CATEGORIES'] ?? [];
        if (empty($allowedCategories)) {
            ShowError("Для сотрудника не указаны допустимые категории комфорта");
            return;
        }

        $bookedCars = $this->getBookedCarIds($startDate, $endDate);
        $cars = $this->getAvailableCars($allowedCategories, $bookedCars);

        $this->arResult['CARS'] = $cars;
        $this->includeComponentTemplate();
    }

    protected function getEntityDataClass($hlblockName)
    {
        $hlblock = HL\HighloadBlockTable::getList([
            'filter' => ['=NAME' => $hlblockName]
        ])->fetch();

        if (!$hlblock) {
            throw new SystemException("HL-блок {$hlblockName} не найден");
        }

        $entity = HL\HighloadBlockTable::compileEntity($hlblock);
        return $entity->getDataClass();
    }

    protected function getEmployeeByUserId($userId)
    {
        $employeeClass = $this->getEntityDataClass('Employee');

        $employee = $employeeClass::getList([
            'filter' => ['UF_USER_ID' => $userId],
            'limit' => 1
        ])->fetch();

        return $employee;
    }

    protected function getBookedCarIds($startDate, $endDate)
    {
        $bookingClass = $this->getEntityDataClass('Booking');

        $bookings = $bookingClass::getList([
            'filter' => [
                [
                    'LOGIC' => 'OR',
                    [
                        '<UF_DATE_FROM' => $endDate,
                        '>UF_DATE_TO' => $startDate,
                    ]
                ]
            ],
            'select' => ['UF_CAR_ID']
        ])->fetchAll();

        $bookedCarIds = array_column($bookings, 'UF_CAR_ID');
        return array_unique($bookedCarIds);
    }

    protected function getAvailableCars(array $allowedCategories, array $bookedCarIds)
    {
        $carClass = $this->getEntityDataClass('Car');
        $categoryClass = $this->getEntityDataClass('ComfortCategory');
        $driverClass = $this->getEntityDataClass('Driver');

        foreach ($allowedCategories as $allowedCategorie) {
            $cars[] = $carClass::getList([
                'filter' => [
                    '!ID' => $bookedCarIds ?: false,
                    'UF_COMFORT_CATEGORY_ID' => $allowedCategorie
                ],
                'select' => ['ID', 'UF_MODEL', 'UF_COMFORT_CATEGORY_ID', 'UF_DRIVER_ID']
            ])->fetchAll();
        }

        // Получение категорий
        $categories = $categoryClass::getList()->fetchAll();
        $categoryMap = [];
        foreach ($categories as $cat) {
            $categoryMap[$cat['ID']] = $cat['UF_NAME'];
        }

        // Получение водителей
        $drivers = $driverClass::getList()->fetchAll();
        $driverMap = [];
        foreach ($drivers as $d) {
            $driverMap[$d['ID']] = $d['UF_NAME'];
        }

        foreach ($cars as &$carss) {
            if (empty($carss)){
                continue;
            }
            foreach ($carss as &$car) {
                $car['CATEGORY'] = $categoryMap[$car['UF_COMFORT_CATEGORY_ID']] ?? 'Неизвестно';
                $car['DRIVER'] = $driverMap[$car['UF_DRIVER_ID']] ?? 'Неизвестно';
            }
        }

        return $cars;
    }
}
