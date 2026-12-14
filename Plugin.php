<?php namespace Whats360\Shopaholic;

use Event;
use System\Classes\PluginBase;
use Lovata\OrdersShopaholic\Models\Order;
use Lovata\OrdersShopaholic\Classes\Processor\OrderProcessor;
use Whats360\OrderAlerts\Classes\Events;
use Whats360\Shopaholic\Classes\OrderAlert;

/**
 * Connects Whats360 Order Alerts to Shopaholic. This plugin only listens: it
 * reads the order, works out which of the six events happened, and hands the
 * data to the base plugin. All the sending lives there.
 */
class Plugin extends PluginBase
{
    public $require = ['Whats360.OrderAlerts', 'Lovata.Shopaholic', 'Lovata.OrdersShopaholic'];

    public function pluginDetails()
    {
        return [
            'name'        => 'Whats360 Order Alerts for Shopaholic',
            'description' => 'Sends Whats360 alerts when a Shopaholic order is created or its status changes.',
            'author'      => 'Whats360',
            'icon'        => 'icon-shopping-cart',
            'homepage'    => 'https://whats360.live',
        ];
    }

    public function boot()
    {
        // A new order. The event carries the saved Order model.
        Event::listen(OrderProcessor::EVENT_ORDER_CREATED, function ($obOrder) {
            if ($obOrder instanceof Order) {
                OrderAlert::forEvent(Events::ORDER_CREATED, $obOrder);
            }
        });

        // A status change. The old status is taken while the record is being
        // updated, because by the time the update has finished the model may
        // already report the new value as its original.
        Event::listen('eloquent.updating: ' . Order::class, function ($obOrder) {
            if ($obOrder instanceof Order && $obOrder->isDirty('status_id')) {
                OrderAlert::rememberStatus($obOrder, $obOrder->getOriginal('status_id'));
            }
        });

        Event::listen('eloquent.updated: ' . Order::class, function ($obOrder) {
            if ($obOrder instanceof Order && $obOrder->wasChanged('status_id')) {
                OrderAlert::statusChanged($obOrder, OrderAlert::forgetStatus($obOrder));
            }
        });
    }
}
