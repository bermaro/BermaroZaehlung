<?php

namespace BermaroZaehlung\Providers;

use Plenty\Plugin\RouteServiceProvider;
use Plenty\Plugin\Routing\ApiRouter;
use Plenty\Plugin\Routing\Router;

/**
 * Adressen des Plugins.
 */
class BermaroZaehlungRouteServiceProvider extends RouteServiceProvider
{
    /**
     * @param Router    $router
     * @param ApiRouter $api
     */
    public function map(Router $router, ApiRouter $api)
    {
        // Öffentlich im Shop
        $router->get('bermaro-zaehlung/bild/{seite}', 'BermaroZaehlung\Controllers\ZaehlController@bild');
        $router->get('bermaro-zaehlung', 'BermaroZaehlung\Controllers\ZaehlController@seite');

        // Nur mit Plenty-Anmeldung: /rest/bermaro-zaehlung/summen
        $api->version(['v1'], ['middleware' => ['oauth']], function ($router) {
            $router->get('bermaro-zaehlung/summen', ['uses' => 'BermaroZaehlung\Controllers\BerichtController@summen']);
        });
    }
}
