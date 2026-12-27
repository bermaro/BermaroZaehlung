<?php

namespace BermaroZaehlung\Containers;

use BermaroZaehlung\Helpers\ZaehlConfig;
use IO\Helper\Utils;
use Plenty\Plugin\Log\Loggable;
use Plenty\Plugin\Templates\Twig;

/**
 * Inhalt für den Container "Ceres::PageDesign.AfterOpeningBodyTag".
 * Bindet auf den vier gezählten Seitenarten ein unsichtbares Bild vom eigenen Shop ein.
 */
class ZaehlbildContainer
{
    use Loggable;

    /**
     * @param Twig $twig
     * @return string
     */
    public function call(Twig $twig)
    {
        try {
            /** @var ZaehlConfig $config */
            $config = pluginApp(ZaehlConfig::class);
            if (!$config->istAktiv() || Utils::isShopBuilder()) {
                return '';
            }

            $seite = $config->aktuelleSeite();
            if ($seite === '') {
                return '';
            }

            return $twig->render('BermaroZaehlung::Zaehlbild', ['seite' => $seite]);
        } catch (\Throwable $exception) {
            // Ein Fehler in der Zählung darf den Shop niemals lahmlegen
            $this->getLogger(__METHOD__)->error('BermaroZaehlung::Log.containerFehler', ['message' => $exception->getMessage()]);
            return '';
        }
    }
}
