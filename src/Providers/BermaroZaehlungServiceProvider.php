<?php

namespace BermaroZaehlung\Providers;

use BermaroZaehlung\Crons\TagesabschlussCron;
use Plenty\Modules\Cron\Services\CronContainer;
use Plenty\Plugin\ServiceProvider;

/**
 * Meldet das Plugin bei Plenty an.
 */
class BermaroZaehlungServiceProvider extends ServiceProvider
{
    /**
     * Adressen des Plugins anmelden
     */
    public function register()
    {
        $this->getApplication()->register(BermaroZaehlungRouteServiceProvider::class);
    }

    /**
     * Täglichen Lauf anmelden
     *
     * @param CronContainer $cronContainer
     */
    public function boot(CronContainer $cronContainer)
    {
        $cronContainer->add(CronContainer::DAILY, TagesabschlussCron::class);
    }
}
