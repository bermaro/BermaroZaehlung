<?php

namespace BermaroZaehlung\Services;

use BermaroZaehlung\Helpers\ZaehlConfig;
use BermaroZaehlung\Models\Aufruf;
use BermaroZaehlung\Models\Tagessumme;
use Plenty\Modules\Plugin\DataBase\Contracts\DataBase;

/**
 * Speichert Aufrufe, fasst sie zu Tagessummen zusammen und liefert die Summen aus.
 */
class ZaehlService
{
    /** Höchstens so viele Tage (je Shop einzeln gerechnet) arbeitet ein nächtlicher Lauf ab */
    const MAX_TAGE_JE_LAUF = 180;

    /** @var DataBase */
    private $datenbank;

    /**
     * @param DataBase $datenbank
     */
    public function __construct(DataBase $datenbank)
    {
        $this->datenbank = $datenbank;
    }

    /**
     * Speichert einen Aufruf. Mehr als Shop, Datum und Seitenart wird nicht festgehalten.
     *
     * @param int    $shop
     * @param string $seite
     * @param bool   $testbetrieb
     */
    public function zaehle(int $shop, string $seite, bool $testbetrieb)
    {
        /** @var Aufruf $aufruf */
        $aufruf = pluginApp(Aufruf::class);
        $aufruf->plentyId = $shop;
        $aufruf->datum = date('Y-m-d');
        $aufruf->seite = ($testbetrieb ? ZaehlConfig::TEST_VORSILBE : '') . $seite;

        $this->datenbank->save($aufruf);
    }

    /**
     * Fasst alle abgeschlossenen Tage zusammen und löscht danach deren Einzelzeilen.
     * Bricht ein Lauf ab, holt der nächste ihn nach, ohne doppelt zu zählen.
     */
    public function fasseTageZusammen()
    {
        $heute = date('Y-m-d');

        for ($i = 0; $i < self::MAX_TAGE_JE_LAUF; $i++) {
            $aeltester = $this->datenbank->query(Aufruf::class)->orderBy('datum', 'asc')->limit(1)->get();
            if (count($aeltester) === 0 || (string)$aeltester[0]->datum >= $heute) {
                return;
            }
            $shop = (int)$aeltester[0]->plentyId;
            $datum = (string)$aeltester[0]->datum;

            foreach ($this->alleSeitenarten() as $seite) {
                $anzahl = $this->zaehleEinzelzeilen($shop, $datum, $seite);
                if ($anzahl > 0) {
                    $this->speichereTagessumme($shop, $datum, $seite, $anzahl);
                }
            }

            // Erst löschen, wenn alle Summen dieses Shops und Tages gespeichert sind
            $this->datenbank->query(Aufruf::class)
                ->where('plentyId', '=', $shop)
                ->where('datum', '=', $datum)
                ->delete();
        }
    }

    /**
     * Summen eines Shops je Tag und Seitenart für einen Zeitraum, einschließlich des laufenden Tages.
     *
     * @param int    $shop
     * @param string $von JJJJ-MM-TT
     * @param string $bis JJJJ-MM-TT
     * @return array
     */
    public function summen(int $shop, string $von, string $bis): array
    {
        $tage = [];

        $gespeichert = $this->datenbank->query(Tagessumme::class)
            ->where('plentyId', '=', $shop)
            ->where('datum', '>=', $von)
            ->where('datum', '<=', $bis)
            ->get();
        foreach ($gespeichert as $summe) {
            $tage[$summe->datum][$summe->seite] = max(
                (int)$summe->anzahl,
                $tage[$summe->datum][$summe->seite] ?? 0
            );
        }

        // Tage, die noch nicht zusammengefasst sind (normalerweise nur heute)
        $aeltester = $this->aeltesterEinzeltag($shop);
        if ($aeltester !== '') {
            $ende = min($bis, date('Y-m-d'));
            for ($datum = max($von, $aeltester); $datum <= $ende; $datum = $this->folgetag($datum)) {
                foreach ($this->alleSeitenarten() as $seite) {
                    $anzahl = $this->zaehleEinzelzeilen($shop, $datum, $seite);
                    if ($anzahl > 0) {
                        $tage[$datum][$seite] = max($anzahl, $tage[$datum][$seite] ?? 0);
                    }
                }
            }
        }

        ksort($tage);

        $zeilen = [];
        foreach ($tage as $datum => $seiten) {
            foreach ($this->alleSeitenarten() as $seite) {
                if (isset($seiten[$seite])) {
                    $zeilen[] = ['datum' => $datum, 'seite' => $seite, 'anzahl' => $seiten[$seite]];
                }
            }
        }

        return $zeilen;
    }

    /**
     * Alle Seitenarten, jeweils echt und als Test.
     *
     * @return array
     */
    private function alleSeitenarten(): array
    {
        $alle = ZaehlConfig::SEITEN;
        foreach (ZaehlConfig::SEITEN as $seite) {
            $alle[] = ZaehlConfig::TEST_VORSILBE . $seite;
        }

        return $alle;
    }

    /**
     * Ältestes Datum, zu dem es in diesem Shop noch Einzelzeilen gibt, sonst leer.
     *
     * @param int $shop
     * @return string
     */
    private function aeltesterEinzeltag(int $shop): string
    {
        $zeilen = $this->datenbank->query(Aufruf::class)
            ->where('plentyId', '=', $shop)
            ->orderBy('datum', 'asc')
            ->limit(1)
            ->get();

        return count($zeilen) > 0 ? (string)$zeilen[0]->datum : '';
    }

    /**
     * @param int    $shop
     * @param string $datum
     * @param string $seite
     * @return int
     */
    private function zaehleEinzelzeilen(int $shop, string $datum, string $seite): int
    {
        return (int)$this->datenbank->query(Aufruf::class)
            ->where('plentyId', '=', $shop)
            ->where('datum', '=', $datum)
            ->where('seite', '=', $seite)
            ->count();
    }

    /**
     * Legt die Tagessumme an. Gibt es sie schon (abgebrochener Lauf), bleibt die größere Zahl stehen.
     *
     * @param int    $shop
     * @param string $datum
     * @param string $seite
     * @param int    $anzahl
     */
    private function speichereTagessumme(int $shop, string $datum, string $seite, int $anzahl)
    {
        $vorhanden = $this->datenbank->query(Tagessumme::class)
            ->where('plentyId', '=', $shop)
            ->where('datum', '=', $datum)
            ->where('seite', '=', $seite)
            ->get();

        if (count($vorhanden) > 0) {
            $summe = $vorhanden[0];
            if ((int)$summe->anzahl >= $anzahl) {
                return;
            }
        } else {
            /** @var Tagessumme $summe */
            $summe = pluginApp(Tagessumme::class);
            $summe->plentyId = $shop;
            $summe->datum = $datum;
            $summe->seite = $seite;
        }

        $summe->anzahl = $anzahl;
        $this->datenbank->save($summe);
    }

    /**
     * @param string $datum
     * @return string
     */
    private function folgetag(string $datum): string
    {
        return date('Y-m-d', strtotime($datum . ' +1 day'));
    }
}
