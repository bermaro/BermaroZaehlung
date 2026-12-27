<?php

namespace BermaroZaehlung\Controllers;

use BermaroZaehlung\Services\ZaehlService;
use Plenty\Plugin\Controller;
use Plenty\Plugin\Http\Request;
use Plenty\Plugin\Http\Response;
use Plenty\Plugin\Log\Loggable;

/**
 * Gibt die Summen über die geschützte REST-Schnittstelle aus (nur mit Plenty-Anmeldung).
 */
class BerichtController extends Controller
{
    use Loggable;

    /**
     * Aufruf: GET /rest/bermaro-zaehlung/summen?von=2027-01-01&bis=2027-01-31
     * Ohne Angabe: die letzten 30 Tage.
     *
     * @param Request      $request
     * @param Response     $response
     * @param ZaehlService $zaehlService
     * @return mixed
     */
    public function summen(Request $request, Response $response, ZaehlService $zaehlService)
    {
        try {
            $von = $this->liesDatum($request->get('von', ''), date('Y-m-d', strtotime('-30 days')));
            $bis = $this->liesDatum($request->get('bis', ''), date('Y-m-d'));

            return $response->make(
                json_encode(['von' => $von, 'bis' => $bis, 'summen' => $zaehlService->summen($von, $bis)]),
                200,
                ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']
            );
        } catch (\Throwable $exception) {
            $this->getLogger(__METHOD__)->error('BermaroZaehlung::Log.berichtFehler', ['message' => $exception->getMessage()]);

            return $response->make(
                json_encode(['fehler' => 'Die Summen konnten nicht gelesen werden. Details stehen im Plenty-Log.']),
                500,
                ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']
            );
        }
    }

    /**
     * @param mixed  $wert
     * @param string $standard
     * @return string
     */
    private function liesDatum($wert, string $standard): string
    {
        $wert = is_string($wert) ? $wert : '';

        return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $wert) === 1 ? $wert : $standard;
    }
}
