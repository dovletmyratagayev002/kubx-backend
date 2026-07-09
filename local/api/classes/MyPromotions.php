<?php

namespace Legacy\API;

use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Iblock\ElementTable;
use Legacy\General\Constants;

class MyPromotions
{
    public static function get($arRequest)
    {
        if (!Loader::includeModule('iblock')) {
            throw new \Exception('Модуль iblock не загружен');
        }

        $page = (int)($arRequest['page'] ?? 1);
        $limit = (int)($arRequest['limit'] ?? 10);
        $offset = ($page - 1) * $limit;

        $query = ElementTable::query();
        $query->setSelect(['ID', 'NAME', 'CODE', 'ACTIVE_FROM'])
              ->setFilter([
                  '=IBLOCK_ID' => Constants::IB_MY_PROMOTIONS,
                  '=ACTIVE' => 'Y'
              ])
              ->setOrder(['SORT' => 'ASC'])
              ->setLimit($limit)
              ->setOffset($offset);

        $items = [];
        $result = $query->exec();
        while ($item = $result->fetch()) {
            $items[] = [
                'id'   => $item['ID'],
                'name' => $item['NAME'],
                'code' => $item['CODE'],
                'date' => $item['ACTIVE_FROM'] ? $item['ACTIVE_FROM']->toString() : null,
            ];
        }

        $countQuery = ElementTable::query()
            ->setSelect(['CNT' => new ExpressionField('CNT', 'COUNT(*)')])
            ->setFilter([
                '=IBLOCK_ID' => Constants::IB_MY_PROMOTIONS,
                '=ACTIVE' => 'Y'
            ]);
        $total = $countQuery->exec()->fetch()['CNT'] ?? 0;

        return [
            'items' => $items,
            'total' => (int)$total,
            'page'  => $page,
            'limit' => $limit,
        ];
    }

    public static function getByCode($arRequest)
    {
        $code = trim($arRequest['code'] ?? '');
        if (empty($code)) {
            throw new \Exception('Не передан code');
        }

        if (!Loader::includeModule('iblock')) {
            throw new \Exception('Модуль iblock не загружен');
        }

        $query = ElementTable::query()
            ->setSelect(['ID', 'NAME', 'CODE', 'ACTIVE_FROM'])
            ->setFilter([
                '=IBLOCK_ID' => Constants::IB_MY_PROMOTIONS,
                '=CODE' => $code,
                '=ACTIVE' => 'Y'
            ])
            ->setLimit(1);

        $item = $query->exec()->fetch();
        if (!$item) {
            throw new \Exception('Элемент с таким code не найден');
        }

        return [
            'id'   => $item['ID'],
            'name' => $item['NAME'],
            'code' => $item['CODE'],
            'date' => $item['ACTIVE_FROM'] ? $item['ACTIVE_FROM']->toString() : null,
        ];
    }
}