<?php namespace Whats360\Shopaholic\Classes;

use App;
use Lovata\OrdersShopaholic\Models\Order;
use Whats360\OrderAlerts\Classes\Dispatcher;
use Whats360\OrderAlerts\Models\Settings;

/**
 * Turns a Shopaholic order into the plain data the base plugin understands.
 */
final class OrderAlert
{
    /**
     * The status an order had before the update in progress, kept by order id
     * for the moment between "updating" and "updated".
     *
     * @var array<int, mixed>
     */
    protected static $arPreviousStatus = [];

    public static function rememberStatus(Order $obOrder, $iStatusId): void
    {
        self::$arPreviousStatus[(int) $obOrder->id] = $iStatusId;
    }

    public static function forgetStatus(Order $obOrder)
    {
        $iOrderId = (int) $obOrder->id;

        if (!array_key_exists($iOrderId, self::$arPreviousStatus)) {
            return $obOrder->getOriginal('status_id');
        }

        $iStatusId = self::$arPreviousStatus[$iOrderId];
        unset(self::$arPreviousStatus[$iOrderId]);

        return $iStatusId;
    }

    /**
     * Hand one order to the base plugin under one of the six event keys.
     */
    public static function forEvent(string $sEventKey, Order $obOrder): void
    {
        Dispatcher::dispatch($sEventKey, self::data($obOrder));
    }

    /**
     * A status change happened. The store status code is looked up in the base
     * plugin's status map; a status with no line sends nothing.
     */
    public static function statusChanged(Order $obOrder, $iPreviousStatusId): void
    {
        if ((string) $obOrder->status_id === (string) $iPreviousStatusId) {
            return;
        }

        $sCode = self::statusCode($obOrder);

        if ($sCode === '') {
            return;
        }

        $arMap = Settings::statusMap();
        $sEventKey = $arMap[strtolower($sCode)] ?? null;

        if ($sEventKey === null) {
            return;
        }

        self::forEvent($sEventKey, $obOrder);
    }

    /**
     * The status code of an order. Shopaholic keeps a code next to the
     * translated name, and the code is what the status map matches on.
     */
    public static function statusCode(Order $obOrder): string
    {
        $obStatus = $obOrder->status;

        if (!$obStatus) {
            return '';
        }

        return trim((string) ($obStatus->code ?: $obStatus->name));
    }

    /**
     * The order as the base plugin wants it: the placeholders, the recipient,
     * and the language the order was placed in.
     */
    public static function data(Order $obOrder): array
    {
        $arProperty = is_array($obOrder->property) ? $obOrder->property : [];
        $sPhone = trim((string) ($arProperty['phone'] ?? ''));
        $sName = trim(
            trim((string) ($arProperty['first_name'] ?? '')) . ' ' . trim((string) ($arProperty['last_name'] ?? ''))
        );

        if ($sName === '') {
            $sName = trim((string) ($arProperty['name'] ?? ''));
        }

        $obUser = null;

        try {
            $obUser = $obOrder->user;
        }
        catch (\Throwable $obException) {
            $obUser = null;
        }

        if ($sPhone === '' && $obUser) {
            $sPhone = trim((string) ($obUser->phone ?? ''));
        }

        if ($sName === '' && $obUser) {
            $sName = trim((string) ($obUser->name ?? ''));
        }

        return [
            'order_number'   => (string) $obOrder->order_number,
            'order_total'    => number_format((float) $obOrder->total_price_value, 2, '.', ''),
            'order_currency' => (string) ($obOrder->currency_code ?: optional($obOrder->currency)->code),
            'customer_name'  => $sName,
            'phone'          => $sPhone,
            'order_status'   => self::statusCode($obOrder),
            'site_name'      => self::siteName(),
            'order_url'      => '',
            'language'       => App::getLocale(),
        ];
    }

    /**
     * The store name: the multisite name when there is one, the app name
     * otherwise.
     */
    protected static function siteName(): string
    {
        try {
            if (class_exists(\Site::class)) {
                $obSite = \Site::getCurrent();

                if ($obSite && !empty($obSite->name)) {
                    return (string) $obSite->name;
                }
            }
        }
        catch (\Throwable $obException) {
            // Fall through to the app name.
        }

        return (string) (config('app.name') ?: 'October CMS');
    }
}
