<?php
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\ModuleManager;
use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class company_cars extends CModule
{
    public function __construct()
    {
        $this->MODULE_ID = 'company.cars';
        $this->MODULE_NAME = 'Company Cars';
        $this->MODULE_DESCRIPTION = 'Manage company cars and bookings';
        $this->PARTNER_NAME = 'Only';
        $this->PARTNER_URI = 'https://only.example.com';
    }

    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->installHLBlocks();
        $this->InstallFiles();
    }

    function InstallFiles()
    {
        CopyDirFiles($_SERVER['DOCUMENT_ROOT']."/local/modules/company.cars/install/components/company", $_SERVER['DOCUMENT_ROOT']."/local/components");
        return true;
    }

    public function DoUninstall()
    {
        ModuleManager::unRegisterModule($this->MODULE_ID);
        $this->UnInstallFiles();
    }

    function UnInstallFiles()
    {
        DeleteDirFilesEx($_SERVER['DOCUMENT_ROOT']."/local/components/company");
        return true;
    }

    protected function installHLBlocks()
    {
        \CModule::IncludeModule("highloadblock");

        $this->createHLBlock('ComfortCategory', 'Категория комфорта', [
            ['UF_NAME', 'Название', 'string'],
        ]);

        $this->createHLBlock('Driver', 'Водитель', [
            ['UF_NAME', 'ФИО', 'string'],
        ]);

        $this->createHLBlock('Employee', 'Сотрудник', [
            ['UF_USER_ID', 'ID пользователя', 'integer'],
            ['UF_POSITION', 'Должность', 'string'],
            ['UF_ALLOWED_CATEGORIES', 'Доступные категории', 'integer', true],
        ]);

        $this->createHLBlock('Car', 'Автомобиль', [
            ['UF_MODEL', 'Модель', 'string'],
            ['UF_COMFORT_CATEGORY_ID', 'Категория комфорта', 'integer'],
            ['UF_DRIVER_ID', 'Водитель', 'integer'],
        ]);

        $this->createHLBlock('Booking', 'Бронирование', [
            ['UF_CAR_ID', 'Машина', 'integer'],
            ['UF_DATE_FROM', 'Дата начала', 'datetime'],
            ['UF_DATE_TO', 'Дата окончания', 'datetime'],
        ]);
    }

    protected function createHLBlock($name, $tableName, $fields)
    {
        $tableName = strtolower($tableName);
        $result = HL\HighloadBlockTable::add([
            'NAME' => $name,
            'TABLE_NAME' => 'b_' . strtolower($name)
        ]);

        if ($result->isSuccess()) {
            $hlblockId = $result->getId();
            foreach ($fields as $field) {
                $this->addUserField($hlblockId, $field[0], $field[1], $field[2], $field[3] ?? false);
            }
        }
    }

    protected function addUserField($hlblockId, $fieldName, $fieldLabel, $fieldType, $isMultiple = false)
    {
        global $APPLICATION;

        $entityId = 'HLBLOCK_' . $hlblockId;

        $arFields = [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $fieldName,
            'USER_TYPE_ID' => $fieldType,
            'XML_ID' => $fieldName,
            'SORT' => 100,
            'MULTIPLE' => $isMultiple ? 'Y' : 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [],
            'EDIT_FORM_LABEL' => ['ru' => $fieldLabel],
            'LIST_COLUMN_LABEL' => ['ru' => $fieldLabel],
            'LIST_FILTER_LABEL' => ['ru' => $fieldLabel],
        ];

        $userTypeEntity = new CUserTypeEntity();
        $userTypeEntity->Add($arFields);
    }
}
