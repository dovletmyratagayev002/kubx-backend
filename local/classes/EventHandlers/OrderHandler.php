<?php

namespace Legacy\EventHandlers;

use Bitrix\Main\Loader;
use Bitrix\Sale\Order;
use Bitrix\Highloadblock\HighloadBlockTable;
use Legacy\General\Constants;

class OrderHandler
{
    public static function onSaleOrderSaved($eventOrId)
    {

        file_put_contents(__DIR__ . '/test.log', "=== Handler called at " . date('Y-m-d H:i:s') . " ===\n", FILE_APPEND);
        file_put_contents(__DIR__ . '/test.log', "Input: " . print_r($eventOrId, true) . "\n", FILE_APPEND);

        $orderId = 0;


        if ($eventOrId instanceof \Bitrix\Main\Event) {
            file_put_contents(__DIR__ . '/test.log', "Type: Event D7\n", FILE_APPEND);
            $order = $eventOrId->getParameter('ENTITY');
            if ($order instanceof Order) {
                $orderId = (int)$order->getId();
            }
        }

        elseif (is_array($eventOrId) && isset($eventOrId['ID'])) {
            file_put_contents(__DIR__ . '/test.log', "Type: array (old kernel)\n", FILE_APPEND);
            $orderId = (int)$eventOrId['ID'];
        }

        elseif (is_numeric($eventOrId)) {
            file_put_contents(__DIR__ . '/test.log', "Type: numeric ID\n", FILE_APPEND);
            $orderId = (int)$eventOrId;
        }

        file_put_contents(__DIR__ . '/test.log', "Order ID: " . $orderId . "\n", FILE_APPEND);

        if ($orderId <= 0) {
            file_put_contents(__DIR__ . '/test.log', "Order ID invalid, exit\n", FILE_APPEND);
            return;
        }

        try {
            if (!Loader::includeModule('sale') || !Loader::includeModule('highloadblock')) {
                file_put_contents(__DIR__ . '/test.log', "Modules not loaded, exit\n", FILE_APPEND);
                return;
            }

            $order = Order::load($orderId);
            if (!$order) {
                file_put_contents(__DIR__ . '/test.log', "Order not found, exit\n", FILE_APPEND);
                return;
            }

            $userId = (int)$order->getUserId();
            file_put_contents(__DIR__ . '/test.log', "User ID: " . $userId . "\n", FILE_APPEND);
            if ($userId <= 0) {
                file_put_contents(__DIR__ . '/test.log', "No user, exit\n", FILE_APPEND);
                return;
            }

            $propertyCollection = $order->getPropertyCollection();
            $allProperties = [];

            foreach ($propertyCollection as $property) {
                $propData = $property->getProperty();
                $code = isset($propData['CODE']) ? trim($propData['CODE']) : '';
                $value = $property->getValue();
                if (!empty($code)) {
                    $allProperties[$code] = $value;
                }
            }


            $shipmentCollection = $order->getShipmentCollection();
            if ($shipmentCollection) {
                foreach ($shipmentCollection as $shipment) {
                    if (!$shipment->isSystem()) {
                        $allProperties['DELIVERY_ID'] = $shipment->getDeliveryId();
                        break;
                    }
                }
            }

            $paymentCollection = $order->getPaymentCollection();
            if ($paymentCollection) {
                foreach ($paymentCollection as $payment) {
                    $allProperties['PAYMENT_ID'] = $payment->getPaymentSystemId();
                    break;
                }
            }

            file_put_contents(__DIR__ . '/test.log', "Properties collected: " . print_r($allProperties, true) . "\n", FILE_APPEND);


            if (empty($allProperties)) {
                $allProperties['EMPTY_PROPS_FALLBACK'] = 'Y';
            }

            $jsonProps = json_encode($allProperties, JSON_UNESCAPED_UNICODE);

            $hlblock = HighloadBlockTable::getById(Constants::HLBLOCK_LAST_ORDER_DATA)->fetch();
            if (!$hlblock) {
                file_put_contents(__DIR__ . '/test.log', "HL-block not found\n", FILE_APPEND);
                return;
            }

            $entity = HighloadBlockTable::compileEntity($hlblock);
            $entityDataClass = $entity->getDataClass();

            $existing = $entityDataClass::getList([
                'filter' => ['=UF_USER_ID' => $userId],
                'select' => ['ID'],
                'limit'  => 1
            ])->fetch();

            $data = [
                'UF_USER_ID'     => $userId,
                'UF_DELIVERY_ID' => $allProperties['DELIVERY_ID'] ?? '',
                'UF_PAYMENT_ID'  => $allProperties['PAYMENT_ID'] ?? '',
                'UF_ORDER_PROPS' => $jsonProps,
            ];

            file_put_contents(__DIR__ . '/test.log', "Data to save: " . print_r($data, true) . "\n", FILE_APPEND);

            if ($existing) {
                $result = $entityDataClass::update($existing['ID'], $data);
                file_put_contents(__DIR__ . '/test.log', "Update result: " . ($result->isSuccess() ? 'success' : 'fail') . "\n", FILE_APPEND);
            } else {
                $result = $entityDataClass::add($data);
                file_put_contents(__DIR__ . '/test.log', "Add result: " . ($result->isSuccess() ? 'success' : 'fail') . "\n", FILE_APPEND);
            }

            if (!$result->isSuccess()) {
                file_put_contents(__DIR__ . '/test.log', "Errors: " . implode(', ', $result->getErrorMessages()) . "\n", FILE_APPEND);
            }

        } catch (\Exception $e) {
            file_put_contents(__DIR__ . '/test.log', "EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
            \Bitrix\Main\Diag\Debug::writeToFile(
                "Исключение в OrderHandler: " . $e->getMessage(),
                "",
                "/local/classes/EventHandlers/order_debug.log"
            );
        }

        file_put_contents(__DIR__ . '/test.log', "=== Handler finished ===\n\n", FILE_APPEND);
    }
}