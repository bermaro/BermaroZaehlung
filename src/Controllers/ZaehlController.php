<?php

namespace BermaroZaehlung\Controllers;

use BermaroZaehlung\Helpers\ZaehlConfig;
use BermaroZaehlung\Services\ZaehlService;
use Plenty\Plugin\Controller;
use Plenty\Plugin\Http\Request;
use Plenty\Plugin\Http\Response;
use Plenty\Plugin\Log\Loggable;
use Plenty\Plugin\Templates\Twig;

/**
 * Öffentliche Adressen des Plugins: das Zählbild und die Widerspruchsseite.
 */
class ZaehlController extends Controller
{
    use Loggable;

    /** Name des Cookies, das die Widerspruchsseite im Browser setzt. Einziger Inhalt: "aus" */
    const COOKIE = 'bermaro_zaehlung';

    /** Unsichtbares Bild, 1 x 1 Punkt */
    const BILD = '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"></svg>';

    /**
     * Zählt den Aufruf und liefert das unsichtbare Bild.
     *
     * @param Request      $request
     * @param Response     $response
     * @param ZaehlConfig  $config
     * @param ZaehlService $zaehlService
     * @param string       $seite
     * @return Response
     */
    public function bild(Request $request, Response $response, ZaehlConfig $config, ZaehlService $zaehlService, $seite)
    {
        try {
            if (in_array($seite, ZaehlConfig::SEITEN, true)
                && $config->istAktiv()
                && !$this->hatWidersprochen($request)
            ) {
                $zaehlService->zaehle($config->shopNummer(), $seite, $config->istTestbetrieb());

                if ($config->istTestbetrieb()) {
                    // Nur im Testbetrieb: heutige Summen ins Plenty-Log schreiben, zur Kontrolle
                    $heute = date('Y-m-d');
                    $this->getLogger(__METHOD__)->report('BermaroZaehlung::Log.testStand', [
                        'art'    => [
                            'ziel'    => $request->header('sec-fetch-dest', ''),
                            'modus'   => $request->header('sec-fetch-mode', ''),
                            'zweck'   => $request->header('sec-purpose', $request->header('purpose', '')),
                            'herkunft' => $request->header('referer', ''),
                            'browser' => $request->header('user-agent', '')
                        ],
                        'summen' => $zaehlService->summen($config->shopNummer(), $heute, $heute)
                    ]);
                }
            }
        } catch (\Throwable $exception) {
            // Das Bild wird trotzdem ausgeliefert, damit im Shop nichts kaputt aussieht
            $this->getLogger(__METHOD__)->error('BermaroZaehlung::Log.zaehlFehler', ['message' => $exception->getMessage()]);
        }

        return $response->make(self::BILD, 200, [
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0'
        ]);
    }

    /**
     * Zeigt die Seite mit dem Schalter. Umgeschaltet wird im Browser, siehe Widerspruch.twig.
     *
     * @param Request  $request
     * @param Response $response
     * @param Twig     $twig
     * @return Response
     */
    public function seite(Request $request, Response $response, Twig $twig)
    {
        $ausgeschaltet = $this->hatWidersprochen($request);

        try {
            $html = $twig->render('BermaroZaehlung::Widerspruch', ['ausgeschaltet' => $ausgeschaltet]);
        } catch (\Throwable $exception) {
            $this->getLogger(__METHOD__)->error('BermaroZaehlung::Log.seiteFehler', ['message' => $exception->getMessage()]);
            $html = $ausgeschaltet ? 'Die Zählung ist ausgeschaltet.' : 'Die Zählung ist eingeschaltet.';
        }

        return $response->make($html, 200, [
            'Content-Type'  => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Robots-Tag'  => 'noindex, nofollow'
        ]);
    }

    /**
     * Prüft nur, ob das Widerspruchs-Cookie vorhanden ist. Andere Cookies werden nicht ausgewertet.
     *
     * @param Request $request
     * @return bool
     */
    private function hatWidersprochen(Request $request): bool
    {
        $cookies = $request->header('cookie', '');
        if (is_array($cookies)) {
            $cookies = implode('; ', $cookies);
        }

        return preg_match('/(^|;\s*)' . self::COOKIE . '=aus(;|$)/', (string)$cookies) === 1;
    }
}
