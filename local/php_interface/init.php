<?php

if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/local/vendor/autoload.php')) {
    require($_SERVER['DOCUMENT_ROOT'] . '/local/vendor/autoload.php');
}

if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/functions.php')) {
    require($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/functions.php');
}

if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/events.php')) {
    require($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/events.php');
}

if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/agents.php')) {
    require($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/agents.php');
}

use Bitrix\Main\EventManager;

$eventManager = EventManager::getInstance();
$eventManager->addEventHandler('sale', 'OnSaleOrderAdd', ['Legacy\EventHandlers\OrderHandler', 'onSaleOrderSaved']);


AddEventHandler("sale", "OnAfterOrderAdd", function($orderId, $arFields) {

    file_put_contents(__DIR__ . '/order_debug.log', "OnAfterOrderAdd: order $orderId\n", FILE_APPEND);
    

    if (class_exists('\Legacy\EventHandlers\OrderHandler')) {
        \Legacy\EventHandlers\OrderHandler::onSaleOrderSaved($orderId);
    }
});



AddEventHandler("sale", "OnAfterOrderAdd", function($orderId, $arFields) {

    file_put_contents(__DIR__ . '/order_debug.log', "OnAfterOrderAdd: order $orderId at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
    

    if (class_exists('\Legacy\EventHandlers\OrderHandler')) {
        try {
            \Legacy\EventHandlers\OrderHandler::onSaleOrderSaved($orderId);
            file_put_contents(__DIR__ . '/order_debug.log', "OrderHandler executed for $orderId\n", FILE_APPEND);
        } catch (\Exception $e) {
            file_put_contents(__DIR__ . '/order_debug.log', "Error: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    } else {
        file_put_contents(__DIR__ . '/order_debug.log', "OrderHandler class not found\n", FILE_APPEND);
    }
});