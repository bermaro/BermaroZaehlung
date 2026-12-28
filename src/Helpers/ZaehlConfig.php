<?php

namespace BermaroZaehlung\Helpers;

use IO\Extensions\Constants\ShopUrls;
use IO\Helper\RouteConfig;
use IO\Helper\Utils;
use IO\Services\TemplateService;
use Plenty\Plugin\ConfigRepository;
use Plenty\Plugin\Http\Request;

/**
 * Liest die Einstellungen des Plugins und erkennt die Seitenart.
 */
class ZaehlConfig
{
    /** Vorsilbe, mit der Zahlen aus dem Testbetrieb getrennt gespeichert werden */
    const TEST_VORSILBE = 'test_';

    /** Die einzigen Seitenarten, die gezählt werden */
    const SEITEN = ['produktseite', 'warenkorb', 'kasse', 'bestellbestaetigung'];

    /** @var ConfigRepository */
    private $config;

    /**
     * @param ConfigRepository $config
     */
    public function __construct(ConfigRepository $config)
    {
        $this->config = $config;
    }

    /**
     * Ist die Zählung eingeschaltet und sind wir im richtigen Shop?
     *
     * @return bool
     */
    public function istAktiv(): bool
    {
        $gewuenschterShop = $this->shopNummer();

        return $this->liesSchalter('general.active', false)
            && $gewuenschterShop > 0
            && $gewuenschterShop === (int)Utils::getPlentyId();
    }

    /**
     * Eingestellte Plenty-ID des Shops, in dem gezählt wird.
     *
     * @return int
     */
    public function shopNummer(): int
    {
        return (int)$this->config->get('BermaroZaehlung.general.plentyId', 0);
    }

    /**
     * Läuft das Plugin im Testbetrieb? Im Zweifel ja, damit nie versehentlich echte Zahlen entstehen.
     *
     * @return bool
     */
    public function istTestbetrieb(): bool
    {
        return $this->liesSchalter('general.testMode', true);
    }

    /**
     * Seitenart der gerade angezeigten Seite, leer wenn sie nicht gezählt wird.
     *
     * @return string
     */
    public function aktuelleSeite(): string
    {
        $seite = $this->seiteAusVorlage();

        // Links aus Bestell-Mails führen ebenfalls auf die Bestellbestätigung. Sie sind kein neuer Kauf.
        if ($seite === 'bestellbestaetigung' && $this->istAufrufPerLink()) {
            return '';
        }

        return $seite;
    }

    /**
     * Nach dem Kauf leitet der Shop auf die Bestellbestätigung ohne Auftragsnummer weiter.
     * Links aus E-Mails und aus dem Kundenkonto enthalten dagegen immer die Auftragsnummer in der Adresse.
     * Die Nummer selbst wird nicht gelesen und nicht gespeichert.
     *
     * @return bool
     */
    private function istAufrufPerLink(): bool
    {
        /** @var Request $request */
        $request = pluginApp(Request::class);
        $adresse = (string)$request->getRequestUri();

        return preg_match('#[?&](?:orderId|accessKey)=#i', $adresse) === 1
            || preg_match('#^/(?:[a-z]{2}/)?confirmation/\d+#', $adresse) === 1;
    }

    /**
     * Seitenart nach der Vorlage des Shops.
     *
     * @return string
     */
    private function seiteAusVorlage(): string
    {
        $vorlage = (string)TemplateService::$currentTemplate;

        if ($vorlage === 'tpl.item') {
            return 'produktseite';
        }
        if (strpos($vorlage, 'tpl.basket') === 0) {
            return 'warenkorb';
        }
        if (strpos($vorlage, 'tpl.checkout') === 0) {
            return 'kasse';
        }
        if (strpos($vorlage, 'tpl.confirmation') === 0) {
            return 'bestellbestaetigung';
        }

        // Ist der Warenkorb (oder die Kasse) als Kategorie mit dem ShopBuilder gebaut, meldet der Shop
        // nur eine allgemeine Kategorie-Vorlage. Dann entscheidet die Adresse, wie im Shop selbst.
        if (strpos($vorlage, 'tpl.category') === 0) {
            /** @var ShopUrls $shopUrls */
            $shopUrls = pluginApp(ShopUrls::class);

            if ($shopUrls->is(RouteConfig::BASKET)) {
                return 'warenkorb';
            }
            if ($shopUrls->is(RouteConfig::CHECKOUT)) {
                return 'kasse';
            }
            if ($shopUrls->is(RouteConfig::CONFIRMATION)) {
                return 'bestellbestaetigung';
            }

            // Manche Shops haben zwei Adressen für dieselbe Seite, zum Beispiel /basket und
            // /content/warenkorb. Der Shop kennt nur die eingestellte, deshalb hier die zweite.
            return $this->seiteAusAdresse();
        }

        return '';
    }

    /**
     * Erkennt Warenkorb, Kasse und Bestellbestätigung an der Adresse /content/...
     *
     * @return string
     */
    private function seiteAusAdresse(): string
    {
        /** @var Request $request */
        $request = pluginApp(Request::class);
        $pfad = explode('?', (string)$request->getRequestUri())[0];
        $treffer = [];

        if (preg_match('#^/(?:[a-z]{2}/)?content/(warenkorb|kasse|bestellbestaetigung)/?$#', $pfad, $treffer) === 1) {
            return $treffer[1];
        }

        return '';
    }

    /**
     * Plenty liefert Schalter je nach Stelle als true, "true", "1" oder 1.
     *
     * @param string $schluessel
     * @param bool   $standard
     * @return bool
     */
    private function liesSchalter(string $schluessel, bool $standard): bool
    {
        $wert = $this->config->get('BermaroZaehlung.' . $schluessel, $standard);

        // Fehlt der Eintrag, gilt der sichere Standard
        if ($wert === null || $wert === '') {
            return $standard;
        }

        return $wert === true || $wert === 1 || $wert === '1' || $wert === 'true';
    }
}
