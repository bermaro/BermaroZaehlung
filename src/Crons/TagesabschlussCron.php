<?php

namespace BermaroZaehlung\Crons;

use BermaroZaehlung\Services\ZaehlService;
use Plenty\Modules\Cron\Contracts\CronHandler;
use Plenty\Plugin\Log\Loggable;

/**
 * Läuft einmal täglich: bildet Tagessummen und löscht die Einzelzeilen.
 */
class TagesabschlussCron extends CronHandler
{
    use Loggable;

    /**
     * Wird von Plenty einmal täglich gestartet
     */
    public function handle()
    {
        try {
            /** @var ZaehlService $zaehlService */
            $zaehlService = pluginApp(ZaehlService::class);
            $zaehlService->fasseTageZusammen();
        } catch (\Throwable $exception) {
            $this->getLogger(__METHOD__)->error('BermaroZaehlung::Log.summenFehler', ['message' => $exception->getMessage()]);
        }
    }
}
