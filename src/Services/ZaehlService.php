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
    /** Höchstens so viele Tage arbeitet ein nächtlicher Lauf ab */
    const MAX_TAGE_JE_LAUF = 60;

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
     * Speichert einen Aufruf. Mehr als Datum und Seitenart wird nicht festgehalten.
     *
     * @param string $seite
     * @param bool   $testbetrieb
     */
    public function zaehle(string $seite, bool $testbetrieb)
    {
        /** @var Aufruf $aufruf */
        $aufruf = pluginApp(Aufruf::class);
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
            $datum = $this->aeltesterEinzeltag();
            if ($datum === '' || $datum >= $heute) {
                return;
            }

            foreach ($this->alleSeitenarten() as $seite) {
                $anzahl = $this->zaehleEinzelzeilen($datum, $seite);
                if ($anzahl > 0) {
                    $this->speichereTagessumme($datum, $seite, $anzahl);
                }
            }

            // Erst löschen, wenn alle Summen dieses Tages gespeichert sind
            $this->datenbank->query(Aufruf::class)->where('datum', '=', $datum)->delete();
        }
    }

    /**
     * Summen je Tag und Seitenart für einen Zeitraum, einschließlich des laufenden Tages.
     *
     * @param string $von JJJJ-MM-TT
     * @param string $bis JJJJ-MM-TT
     * @return array
     */
    public function summen(string $von, string $bis): array
    {
        $tage = [];

        $gespeichert = $this->datenbank->query(Tagessumme::class)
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
        $aeltester = $this->aeltesterEinzeltag();
        if ($aeltester !== '') {
            $ende = min($bis, date('Y-m-d'));
            for ($datum = max($von, $aeltester); $datum <= $ende; $datum = $this->folgetag($datum)) {
                foreach ($this->alleSeitenarten() as $seite) {
                    $anzahl = $this->zaehleEinzelzeilen($datum, $seite);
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
     * Ältestes Datum, zu dem es noch Einzelzeilen gibt, sonst leer.
     *
     * @return string
     */
    private function aeltesterEinzeltag(): string
    {
        $zeilen = $this->datenbank->query(Aufruf::class)->orderBy('datum', 'asc')->limit(1)->get();

        return count($zeilen) > 0 ? (string)$zeilen[0]->datum : '';
    }

    /**
     * @param string $datum
     * @param string $seite
     * @return int
     */
    private function zaehleEinzelzeilen(string $datum, string $seite): int
    {
        return (int)$this->datenbank->query(Aufruf::class)
            ->where('datum', '=', $datum)
            ->where('seite', '=', $seite)
            ->count();
    }

    /**
     * Legt die Tagessumme an. Gibt es sie schon (abgebrochener Lauf), bleibt die größere Zahl stehen.
     *
     * @param string $datum
     * @param string $seite
     * @param int    $anzahl
     */
    private function speichereTagessumme(string $datum, string $seite, int $anzahl)
    {
        $vorhanden = $this->datenbank->query(Tagessumme::class)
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
