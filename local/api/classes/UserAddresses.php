<?php

namespace Legacy\API;

use Bitrix\Main\Loader;
use Bitrix\Highloadblock\HighloadBlockTable;
use Legacy\General\Constants;

class UserAddresses
{
    public static function get($arRequest)
    {
        global $USER;
        $userId = (int)$USER->GetID();
        if ($userId <= 0) {
            return ['error' => 'Пользователь не авторизован'];
        }

        if (!Loader::includeModule('highloadblock')) {
            return ['error' => 'Модуль highloadblock не загружен'];
        }

        try {
            $hlblock = HighloadBlockTable::getById(Constants::HLBLOCK_USER_ADDRESSES)->fetch();
            if (!$hlblock) {
                return ['error' => 'HL-блок не найден'];
            }

            $entity = HighloadBlockTable::compileEntity($hlblock);
            $entityDataClass = $entity->getDataClass();


            $rsData = $entityDataClass::getList([
                'select' => ['ID', 'UF_NAME', 'UF_ADDRESS'],
                'filter' => ['=UF_USER_ID' => $userId],
                'order'  => ['ID' => 'ASC']
            ]);

            $result = [];
            while ($item = $rsData->fetch()) {
                $result[] = [
                    'id'      => (int)$item['ID'],
                    'name'    => $item['UF_NAME'] ?? '',
                    'address' => $item['UF_ADDRESS'] ?? '',
                ];
            }

            return $result;
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public static function add($arRequest)
    {   
        if (empty($arRequest)) {
            $rawInput = file_get_contents('php://input');
            $arRequest = json_decode($rawInput, true) ?? [];
        }

        global $USER;
        $userId = (int)$USER->GetID();

        if ($userId <= 0) {
            return ['error' => 'Пользователь не авторизован'];
        }

        $name = trim($arRequest['name'] ?? '');
        $address = trim($arRequest['address'] ?? '');

        if (empty($name) || empty($address)) {
            return ['error' => 'Название и адрес обязательны'];
        }

        if (!Loader::includeModule('highloadblock')) {
            return ['error' => 'Модуль highloadblock не загружен'];
        }

        try {
            $hlblock = HighloadBlockTable::getById(Constants::HLBLOCK_USER_ADDRESSES)->fetch();
            if (!$hlblock) {
                return ['error' => 'HL-блок не найден'];
            }

            $entity = HighloadBlockTable::compileEntity($hlblock);
            $entityDataClass = $entity->getDataClass();

            $result = $entityDataClass::add([
                'UF_USER_ID' => $userId,
                'UF_NAME'    => $name,
                'UF_ADDRESS' => $address,
            ]);

            if ($result->isSuccess()) {
                return ['id' => (int)$result->getId()];
            } else {
                return ['error' => 'Ошибка сохранения: ' . implode(', ', $result->getErrorMessages())];
            }
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public static function update($arRequest)
    {

        if (empty($arRequest)) {
            $rawInput = file_get_contents('php://input');
            $arRequest = json_decode($rawInput, true) ?? [];
        }

        global $USER;
        $userId = (int)$USER->GetID();

        if ($userId <= 0) {
            return ['error' => 'Пользователь не авторизован'];
        }

        $id = (int)($arRequest['id'] ?? 0);
        $name = trim($arRequest['name'] ?? '');
        $address = trim($arRequest['address'] ?? '');

        if ($id <= 0 || empty($name) || empty($address)) {
            return ['error' => 'ID, название и адрес обязательны'];
        }

        if (!Loader::includeModule('highloadblock')) {
            return ['error' => 'Модуль highloadblock не загружен'];
        }

        try {
            $hlblock = HighloadBlockTable::getById(Constants::HLBLOCK_USER_ADDRESSES)->fetch();
            if (!$hlblock) {
                return ['error' => 'HL-блок не найден'];
            }

            $entity = HighloadBlockTable::compileEntity($hlblock);
            $entityDataClass = $entity->getDataClass();

            $item = $entityDataClass::getById($id)->fetch();
            if (!$item || (int)$item['UF_USER_ID'] !== $userId) {
                return ['error' => 'Адрес не найден или доступ запрещён'];
            }

            $result = $entityDataClass::update($id, [
                'UF_NAME'    => $name,
                'UF_ADDRESS' => $address,
            ]);

            if ($result->isSuccess()) {
                return ['success' => true];
            } else {
                return ['error' => 'Ошибка обновления: ' . implode(', ', $result->getErrorMessages())];
            }
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public static function delete($arRequest)
    {

        if (empty($arRequest)) {
            $rawInput = file_get_contents('php://input');
            $arRequest = json_decode($rawInput, true) ?? [];
        }

        global $USER;
        $userId = (int)$USER->GetID();

        if ($userId <= 0) {
            return ['error' => 'Пользователь не авторизован'];
        }

        $id = (int)($arRequest['id'] ?? 0);

        if ($id <= 0) {
            return ['error' => 'ID адреса обязателен'];
        }

        if (!Loader::includeModule('highloadblock')) {
            return ['error' => 'Модуль highloadblock не загружен'];
        }

        try {
            $hlblock = HighloadBlockTable::getById(Constants::HLBLOCK_USER_ADDRESSES)->fetch();
            if (!$hlblock) {
                return ['error' => 'HL-блок не найден'];
            }

            $entity = HighloadBlockTable::compileEntity($hlblock);
            $entityDataClass = $entity->getDataClass();

            $item = $entityDataClass::getById($id)->fetch();
            if (!$item || (int)$item['UF_USER_ID'] !== $userId) {
                return ['error' => 'Адрес не найден или доступ запрещён'];
            }

            $result = $entityDataClass::delete($id);

            if ($result->isSuccess()) {
                return ['success' => true];
            } else {
                return ['error' => 'Ошибка удаления: ' . implode(', ', $result->getErrorMessages())];
            }
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}